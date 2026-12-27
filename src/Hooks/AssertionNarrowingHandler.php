<?php

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\NodeFinder;
use Psalm\Context;
use Psalm\Internal\Analyzer\Statements\Expression\ExpressionIdentifier;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\Node\Expr\VirtualArrayDimFetch;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\Storage\Assertion;
use Psalm\Storage\Assertion\ArrayKeyDoesNotExist;
use Psalm\Storage\Assertion\ArrayKeyExists;
use Psalm\Storage\Assertion\DoesNotHaveExactCount;
use Psalm\Storage\Assertion\Empty_;
use Psalm\Storage\Assertion\HasExactCount;
use Psalm\Storage\Assertion\InArray;
use Psalm\Storage\Assertion\IsGreaterThan;
use Psalm\Storage\Assertion\IsGreaterThanOrEqualTo;
use Psalm\Storage\Assertion\IsLessThan;
use Psalm\Storage\Assertion\IsLessThanOrEqualTo;
use Psalm\Storage\Assertion\IsNotIdentical;
use Psalm\Storage\Assertion\NonEmptyCountable;
use Psalm\Storage\Assertion\NotNonEmptyCountable;
use Psalm\Type;
use Psalm\Type\Atomic;
use Psalm\Type\Atomic\Scalar;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TArrayKey;
use Psalm\Type\Atomic\TEnumCase;
use Psalm\Type\Atomic\TFalse;
use Psalm\Type\Atomic\TFloat;
use Psalm\Type\Atomic\TInt;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralInt;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Atomic\TNull;
use Psalm\Type\Atomic\TString;
use Psalm\Type\Atomic\TTrue;
use Psalm\Type\Reconciler;
use Psalm\Type\Union;

/**
 * Narrows the arguments of the assertions whose effect depends on the value of another argument, or on what PHPUnit
 * does with objects: no `@psalm-assert` of a stub can express them. Only types PHPUnit compares like PHP does are
 * narrowed, so an ArrayAccess, Countable or Traversable argument keeps its type.
 */
final class AssertionNarrowingHandler implements AfterCodebasePopulatedInterface, AfterMethodCallAnalysisInterface
{
    private const ASSERT_CLASS_PREFIX = 'phpunit\\framework\\assert::';

    private const NARROWED_METHODS = [
        'assertarrayhaskey' => true,
        'assertarraynothaskey' => true,
        'assertcount' => true,
        'assertnotcount' => true,
        'assertempty' => true,
        'assertnotsame' => true,
        'assertcontains' => true,
        'assertcontainsequals' => true,
        'assertnotcontains' => true,
        'assertgreaterthan' => true,
        'assertgreaterthanorequal' => true,
        'assertlessthan' => true,
        'assertlessthanorequal' => true,
    ];

    /**
     * Some PHPUnit versions declare `assertEmpty()` and `assertContains*()` with assertions that Psalm reports as
     * redundant for an array known not to be empty, or as impossible for an empty Countable.
     */
    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        $storages = $event->getCodebase()->classlike_storage_provider;
        if (!$storages->has('phpunit\\framework\\assert')) {
            return;
        }

        $assert = $storages->get('phpunit\\framework\\assert');
        foreach (['assertempty', 'assertcontains', 'assertcontainsequals'] as $method) {
            if (isset($assert->methods[$method])) {
                $assert->methods[$method]->assertions = [];
            }
        }
    }

    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        $methodId = \strtolower($event->getDeclaringMethodId());
        if (!\str_starts_with($methodId, self::ASSERT_CLASS_PREFIX)) {
            return;
        }

        $method = \substr($methodId, \strlen(self::ASSERT_CLASS_PREFIX));
        if (!isset(self::NARROWED_METHODS[$method])) {
            return;
        }

        $source = $event->getStatementsSource();
        $call = $event->getExpr();
        if (!$source instanceof StatementsAnalyzer || $call->isFirstClassCallable()) {
            return;
        }

        $args = $call->getArgs();
        $first = self::operand($args[0] ?? null, $source);
        // assertEmpty() has no second operand
        $second = self::operand($args[1] ?? $args[0] ?? null, $source);
        if ($first === null
            || $second === null
            || !AssertSameSuggestionHandler::onlyReachesAssert($call, $event)
        ) {
            return;
        }

        self::apply(match ($method) {
            'assertarrayhaskey' => self::offset($first, $second, new ArrayKeyExists()),
            'assertarraynothaskey' => self::offset($first, $second, new ArrayKeyDoesNotExist()),
            'assertcount' => self::count($first, $second, false),
            'assertnotcount' => self::count($first, $second, true),
            'assertempty' => self::empty($first),
            'assertnotsame' => self::notSame($first, $second),
            'assertcontains' => self::contains($first, $second),
            'assertcontainsequals' => self::notEmpty($second),
            'assertnotcontains' => self::notContains($first, $second),
            'assertgreaterthan', 'assertgreaterthanorequal', 'assertlessthan', 'assertlessthanorequal'
                => self::bound($first, $second, $method),
        }, $args, $event, $source);
    }

    /**
     * @return array{Expr, Union}|null null for an argument that is missing, named, unpacked or of an unknown type
     */
    private static function operand(?Arg $arg, StatementsAnalyzer $source): ?array
    {
        $type = $arg === null || $arg->unpack || $arg->name !== null
            ? null
            : $source->getNodeTypeProvider()->getType($arg->value);

        return $arg === null || $type === null ? null : [$arg->value, $type];
    }

    /**
     * @param list<array{Expr, list<Assertion>, bool}> $assertions what to narrow, and whether null passes too
     * @param array<Arg> $args
     */
    private static function apply(
        array $assertions,
        array $args,
        AfterMethodCallAnalysisEvent $event,
        StatementsAnalyzer $source,
    ): void {
        $context = $event->getContext();
        $newTypes = [];
        foreach ($assertions as [$expr, $rules, $nullPasses]) {
            $varId = self::hasKnownOffsets($expr, $nullPasses, $source) && !self::mayChangeLater($expr, $args, $context)
                ? self::varId($expr, $context->self, $source)
                : null;
            if ($varId === null) {
                continue;
            }

            foreach ($rules as $rule) {
                $newTypes[$varId][] = [$rule];
            }
        }

        if ($newTypes === []) {
            return;
        }

        $changed = [];
        // No code location: a redundant or impossible assertion is not an issue of the test
        [$types, $references] = Reconciler::reconcileKeyedTypes(
            $newTypes,
            [],
            $context->vars_in_scope,
            $context->references_in_scope,
            $changed,
            [],
            $source,
            [],
            $context->inside_loop,
        );

        foreach ($changed as $varId => $_) {
            // The assertion always fails for the known type, which may only come from a docblock: keep it
            if (isset($types[$varId]) && $types[$varId]->isNever()) {
                return;
            }
        }

        foreach ($changed as $varId => $_) {
            if (!isset($types[$varId])) {
                continue;
            }

            if (isset($context->vars_in_scope[$varId]) && $context->vars_in_scope[$varId]->hasMixed()) {
                $source->removeMixedAssignments($context, $varId);
            }

            $types[$varId] = $types[$varId]->setFromDocblock();
        }

        $context->vars_in_scope = $types;
        $context->references_in_scope = $references;
    }

    /**
     * Whether an argument evaluated after the operand may change what it reads: `assertCount(1, $a, array_pop($a))`
     *
     * @param array<Arg> $args
     */
    private static function mayChangeLater(Expr $expr, array $args, Context $context): bool
    {
        if ($expr instanceof VirtualArrayDimFetch) {
            return self::mayChangeLater($expr->var, $args, $context)
                || ($expr->dim !== null && self::mayChangeLater($expr->dim, $args, $context));
        }

        while ($args !== [] && \array_shift($args)->value !== $expr);

        $finder = new NodeFinder();
        $isShared = $finder->findFirst(
            $expr,
            static fn(Node $node): bool => $node instanceof PropertyFetch || $node instanceof StaticPropertyFetch,
        ) !== null;
        $references = $context->references_in_scope + \array_flip($context->references_in_scope)
            + $context->references_to_external_scope;
        $variables = [];
        foreach ($finder->findInstanceOf($expr, Variable::class) as $variable) {
            if (\is_string($variable->name)) {
                $variables[$variable->name] = true;
                $isShared = $isShared || isset($references['$' . $variable->name]);
            }
        }

        return $finder->findFirst($args, static function (Node $node) use ($expr, $isShared, $variables): bool {
            if (!$node instanceof CallLike) {
                return $node instanceof Expr\Assign
                    || $node instanceof Expr\AssignOp
                    || $node instanceof Expr\AssignRef
                    || $node instanceof Expr\PreInc
                    || $node instanceof Expr\PreDec
                    || $node instanceof Expr\PostInc
                    || $node instanceof Expr\PostDec
                    || ($node instanceof ArrayItem && $node->byRef);
            }

            // Any call may change a property or a reference, others only what they get: by reference, or an ArrayAccess
            $changed = $expr instanceof ArrayDimFetch
                && ($node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall)
                ? [$node->var]
                : [];
            foreach ($node->getRawArgs() as $arg) {
                if ($arg instanceof Arg) {
                    $changed[] = $arg->value;
                }
            }

            foreach ($changed as $root) {
                while ($root instanceof ArrayDimFetch || $root instanceof PropertyFetch) {
                    $root = $root->var;
                }

                if ($root instanceof Variable && \is_string($root->name) && isset($variables[$root->name])) {
                    return true;
                }
            }

            return $isShared;
        }) !== null;
    }

    /**
     * Psalm adds a narrowed offset to the arrays it is read from, which is wrong for a key that is one of several
     * literals. Where null passes the assertion, the offset may be missing (it reads as null) unless a shape has it.
     */
    private static function hasKnownOffsets(Expr $expr, bool $nullPasses, StatementsAnalyzer $source): bool
    {
        $types = $source->getNodeTypeProvider();
        // The key of assertArrayHasKey() is the one asserted to exist
        $expr = $expr instanceof VirtualArrayDimFetch ? $expr->var : $expr;
        for (; $expr instanceof ArrayDimFetch || $expr instanceof PropertyFetch; $expr = $expr->var) {
            if ($expr instanceof PropertyFetch) {
                continue;
            }

            $key = $expr->dim === null ? null : $types->getType($expr->dim);
            $array = $types->getType($expr->var);
            if ($key === null || $array === null) {
                return false;
            }

            if (!$nullPasses) {
                if ($key->allLiterals() && !$key->isSingleAtomic()) {
                    return false;
                }

                continue;
            }

            $offset = match (true) {
                !$key->isSingleAtomic() => null,
                $key->isSingleStringLiteral() => $key->getSingleStringLiteral()->value,
                $key->isSingleIntLiteral() => $key->getSingleIntLiteral()->value,
                default => null,
            };
            foreach ($array->getAtomicTypes() as $atomic) {
                $property = $atomic instanceof TKeyedArray && $offset !== null
                    ? $atomic->properties[$offset] ?? null
                    : null;
                if ($property === null || $property->possibly_undefined) {
                    return false;
                }
            }
        }

        return true;
    }

    private static function varId(Expr $expr, ?string $self, StatementsAnalyzer $source): ?string
    {
        // An assignment has the id of its variable, which another argument may read before it
        return $expr instanceof Variable
            || $expr instanceof ArrayDimFetch
            || $expr instanceof PropertyFetch
            || $expr instanceof StaticPropertyFetch
            ? ExpressionIdentifier::getExtendedVarId($expr, $self, $source)
            : null;
    }

    /**
     * PHPUnit finds no key that is neither an int nor a string, while array_key_exists() casts it
     *
     * @param array{Expr, Union} $key
     * @param array{Expr, Union} $array
     * @return list<array{Expr, list<Assertion>, bool}>
     */
    private static function offset(array $key, array $array, Assertion $assertion): array
    {
        foreach ($key[1]->getAtomicTypes() as $atomic) {
            if (!$atomic instanceof TInt && !$atomic instanceof TString && !$atomic instanceof TArrayKey) {
                return [];
            }
        }

        return $array[1]->isArray() ? [[new VirtualArrayDimFetch($array[0], $key[0]), [$assertion], false]] : [];
    }

    /**
     * @param array{Expr, Union} $count
     * @param array{Expr, Union} $haystack
     * @return list<array{Expr, list<Assertion>, bool}>
     */
    private static function count(array $count, array $haystack, bool $negated): array
    {
        $number = self::literalInt($count[1]);

        return $number === null || $number < 0 || !$haystack[1]->isArray()
            ? []
            : [[$haystack[0], [match (true) {
                $number === 0 => $negated ? new NonEmptyCountable(true) : new NotNonEmptyCountable(),
                default => $negated ? new DoesNotHaveExactCount($number) : new HasExactCount($number),
            }], false]];
    }

    /**
     * An object may be an empty Countable, also one of a class that isn't but has a subclass that is. A float may be
     * the int 0, which Psalm doesn't accept for float(0).
     *
     * @param array{Expr, Union} $actual
     * @return list<array{Expr, list<Assertion>, bool}>
     */
    private static function empty(array $actual): array
    {
        foreach ($actual[1]->getAtomicTypes() as $atomic) {
            if ($atomic instanceof TFloat
                || (!$atomic instanceof Scalar
                    && !$atomic instanceof TNull
                    && !$atomic instanceof TArray
                    && !$atomic instanceof TKeyedArray)
            ) {
                return [];
            }
        }

        return [[$actual[0], [new Empty_()], true]];
    }

    /**
     * @param array{Expr, Union} $expected
     * @param array{Expr, Union} $actual
     * @return list<array{Expr, list<Assertion>, bool}>
     */
    private static function notSame(array $expected, array $actual): array
    {
        $value = self::singleValue($expected[1]);

        return $value === null ? [] : [[$actual[0], [new IsNotIdentical($value)], !$value instanceof TNull]];
    }

    /**
     * @param array{Expr, Union} $haystack
     * @return list<array{Expr, list<Assertion>, bool}>
     */
    private static function notEmpty(array $haystack): array
    {
        return $haystack[1]->isArray() ? [[$haystack[0], [new NonEmptyCountable(false)], false]] : [];
    }

    /**
     * @param array{Expr, Union} $needle
     * @param array{Expr, Union} $haystack
     * @return list<array{Expr, list<Assertion>, bool}>
     */
    private static function contains(array $needle, array $haystack): array
    {
        $assertions = self::notEmpty($haystack);
        // Psalm accepts an int for a float, so either may hold an int where the other has one
        if ($assertions === [] || $needle[1]->hasFloat()) {
            return $assertions;
        }

        $valueType = null;
        foreach ($haystack[1]->getAtomicTypes() as $array) {
            $valueType = Type::combineUnionTypes(match (true) {
                $array instanceof TKeyedArray => $array->getGenericValueType(),
                $array instanceof TArray => $array->type_params[1],
                default => Type::getMixed(),
            }, $valueType);
        }

        foreach ($valueType->getAtomicTypes() as $atomic) {
            // Arrays and generic objects may hold floats
            if ($atomic instanceof TFloat
                || (!$atomic instanceof Scalar
                    && !$atomic instanceof TNull
                    && !$atomic instanceof TEnumCase
                    && $atomic::class !== TNamedObject::class)
            ) {
                return $assertions;
            }
        }

        return [...$assertions, [$needle[0], [new InArray($valueType)], $valueType->isNullable()]];
    }

    /**
     * The needle is none of the values that a shape always holds
     *
     * @param array{Expr, Union} $needle
     * @param array{Expr, Union} $haystack
     * @return list<array{Expr, list<Assertion>, bool}>
     */
    private static function notContains(array $needle, array $haystack): array
    {
        $shape = $haystack[1]->isSingleAtomic() ? $haystack[1]->getSingleAtomic() : null;
        $rules = [];
        $nullPasses = true;
        foreach ($shape instanceof TKeyedArray ? $shape->properties : [] as $property) {
            $value = $property->possibly_undefined ? null : self::singleValue($property);
            if ($value !== null) {
                $rules[] = new IsNotIdentical($value);
                $nullPasses = $nullPasses && !$value instanceof TNull;
            }
        }

        return [[$needle[0], $rules, $nullPasses]];
    }

    /**
     * Ints only: PHP juggles null, strings and objects, and assert*OrEqual() compares like assertEquals()
     *
     * @param array{Expr, Union} $limit
     * @param array{Expr, Union} $actual
     * @param 'assertgreaterthan'|'assertgreaterthanorequal'|'assertlessthan'|'assertlessthanorequal' $method
     * @return list<array{Expr, list<Assertion>, bool}>
     */
    private static function bound(array $limit, array $actual, string $method): array
    {
        $bound = self::literalInt($limit[1]);

        return $bound === null || !$actual[1]->isInt() ? [] : [[$actual[0], [match ($method) {
            'assertgreaterthan' => new IsGreaterThan($bound),
            'assertgreaterthanorequal' => new IsGreaterThanOrEqualTo($bound),
            'assertlessthan' => new IsLessThan($bound),
            'assertlessthanorequal' => new IsLessThanOrEqualTo($bound),
        }], match ($method) {
            'assertgreaterthan' => false,
            'assertgreaterthanorequal' => $bound === 0,
            'assertlessthan' => $bound !== 0,
            'assertlessthanorequal' => true,
        }]];
    }

    /**
     * @psalm-mutation-free
     */
    private static function literalInt(Union $type): ?int
    {
        return $type->isSingleIntLiteral() ? $type->getSingleIntLiteral()->value : null;
    }

    /**
     * The value the type stands for, if it is a single one. Not for a float (NAN is not identical to itself) nor for
     * a class-string (class names are case-insensitive).
     *
     * @psalm-mutation-free
     */
    private static function singleValue(Union $type): ?Atomic
    {
        $atomic = $type->isSingleAtomic() ? $type->getSingleAtomic() : null;

        return $atomic instanceof TNull
            || $atomic instanceof TTrue
            || $atomic instanceof TFalse
            || $atomic instanceof TLiteralInt
            || $atomic instanceof TEnumCase
            || ($atomic !== null && $atomic::class === TLiteralString::class)
            ? $atomic
            : null;
    }
}
