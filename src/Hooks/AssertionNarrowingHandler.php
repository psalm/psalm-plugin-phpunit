<?php

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use Psalm\Context;
use Psalm\Internal\Analyzer\Statements\Expression\ExpressionIdentifier;
use Psalm\Internal\Analyzer\Statements\ExpressionAnalyzer;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\IssueBuffer;
use Psalm\Node\Expr\VirtualArrayDimFetch;
use Psalm\PhpUnitPlugin\PhpUnit\AssertCall;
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
use Psalm\Storage\Assertion\IsNotType;
use Psalm\Storage\Assertion\IsType;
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
    private const NARROWED_METHODS = [
        'assertarrayhaskey' => true,
        'assertarraynothaskey' => true,
        'assertcount' => true,
        'assertnotcount' => true,
        'assertempty' => true,
        'assertnotsame' => true,
        'assertcontains' => true,
        'assertcontainsequals' => true,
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
        $method = AssertCall::name($event);
        if ($method === null || !isset(self::NARROWED_METHODS[$method])) {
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
            || !AssertCall::onlyReachesAssert($call, $event)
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
            'assertgreaterthan', 'assertgreaterthanorequal', 'assertlessthan', 'assertlessthanorequal'
                => self::bound($first, $second, $method),
        }, $event, $source);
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
     * @param list<array{Expr, Assertion, bool}> $assertions what to narrow, and whether null passes too
     */
    private static function apply(
        array $assertions,
        AfterMethodCallAnalysisEvent $event,
        StatementsAnalyzer $source,
    ): void {
        $context = $event->getContext();
        $newTypes = [];
        $kinds = [];
        $properties = [];
        foreach ($assertions as [$expr, $assertion, $nullPasses]) {
            $varId = self::hasKnownOffsets($expr, $nullPasses, $source)
                ? self::varId($expr, $context->self, $source)
                : null;
            if ($varId !== null) {
                $newTypes[$varId][] = [$assertion];
                // assertArrayHasKey() and assertArrayNotHasKey() assert on the array
                $value = $expr instanceof VirtualArrayDimFetch ? $expr->var : $expr;
                $kinds += self::kind($value, $context->self, $source);
                $properties += self::property($value, $context->self, $source);
            }
        }

        if ($newTypes === [] || self::narrow($newTypes, $context, $source) || $properties === []) {
            return;
        }

        // The assertion always fails for the known type. That type is outdated if a call changed the property where
        // Psalm can't see it: narrow the declared one. If that fails too, a docblock is wrong: keep the known type.
        $declared = clone $context;
        self::forget($properties, $declared);
        IssueBuffer::startRecording();
        foreach ($properties as $property) {
            ExpressionAnalyzer::analyze($source, $property, $declared);
        }
        IssueBuffer::clearRecordingLevel();
        IssueBuffer::stopRecording();

        if (self::narrow($kinds, $declared, $source) && self::narrow($newTypes, $declared, $source)) {
            self::forget($properties, $context);
            $context->vars_in_scope = $declared->vars_in_scope;
            $context->references_in_scope = $declared->references_in_scope;
        }
    }

    /**
     * What stays true of a value that changed: it is still an array, an int or not null if the test relied on that
     *
     * @return array<string, list{list{Assertion}}>
     */
    private static function kind(Expr $expr, ?string $self, StatementsAnalyzer $source): array
    {
        $varId = self::varId($expr, $self, $source);
        $type = $source->getNodeTypeProvider()->getType($expr);
        $kind = match (true) {
            $type === null || $type->isNullable() => null,
            $type->isArray() => new IsType(Type::getArrayAtomic()),
            $type->isInt() => new IsType(new TInt()),
            default => new IsNotType(new TNull()),
        };

        return $varId === null || $kind === null ? [] : [$varId => [[$kind]]];
    }

    /**
     * @return array<string, Expr> the property that is or holds the expression, by its id
     */
    private static function property(Expr $expr, ?string $self, StatementsAnalyzer $source): array
    {
        while ($expr instanceof ArrayDimFetch) {
            $expr = $expr->var;
        }

        $varId = $expr instanceof PropertyFetch || $expr instanceof StaticPropertyFetch
            ? self::varId($expr, $self, $source)
            : null;

        // Cloned, as Psalm keeps the type of an expression by its node
        return $varId === null ? [] : [$varId => clone $expr];
    }

    /**
     * @param array<string, Expr> $properties
     */
    private static function forget(array $properties, Context $context): void
    {
        foreach ($properties as $varId => $_) {
            $context->remove($varId);
        }
    }

    /**
     * @param array<string, non-empty-list<array{Assertion}>> $newTypes
     * @return bool false if the assertions contradict the known types, which are kept then
     */
    private static function narrow(array $newTypes, Context $context, StatementsAnalyzer $source): bool
    {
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
            if (isset($types[$varId]) && $types[$varId]->isNever()) {
                return false;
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

        return true;
    }

    /**
     * Psalm adds a narrowed offset to the arrays it is read from. That is wrong for a key that is one of several
     * literals, and where null passes the assertion: a missing offset reads as null.
     */
    private static function hasKnownOffsets(Expr $expr, bool $nullPasses, StatementsAnalyzer $source): bool
    {
        // The key of assertArrayHasKey() is the one asserted to exist
        $expr = $expr instanceof VirtualArrayDimFetch ? $expr->var : $expr;
        for (; $expr instanceof ArrayDimFetch || $expr instanceof PropertyFetch; $expr = $expr->var) {
            if ($expr instanceof PropertyFetch) {
                continue;
            }

            $key = $expr->dim === null ? null : $source->getNodeTypeProvider()->getType($expr->dim);
            if ($nullPasses || $key === null || ($key->allLiterals() && !$key->isSingleAtomic())) {
                return false;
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
     * @return list<array{Expr, Assertion, bool}>
     */
    private static function offset(array $key, array $array, Assertion $assertion): array
    {
        foreach ($key[1]->getAtomicTypes() as $atomic) {
            if (!$atomic instanceof TInt && !$atomic instanceof TString && !$atomic instanceof TArrayKey) {
                return [];
            }
        }

        return $array[1]->isArray() ? [[new VirtualArrayDimFetch($array[0], $key[0]), $assertion, false]] : [];
    }

    /**
     * @param array{Expr, Union} $count
     * @param array{Expr, Union} $haystack
     * @return list<array{Expr, Assertion, bool}>
     */
    private static function count(array $count, array $haystack, bool $negated): array
    {
        $number = self::literalInt($count[1]);

        return $number === null || $number < 0 || !$haystack[1]->isArray()
            ? []
            : [[$haystack[0], match (true) {
                $number === 0 => $negated ? new NonEmptyCountable(true) : new NotNonEmptyCountable(),
                default => $negated ? new DoesNotHaveExactCount($number) : new HasExactCount($number),
            }, false]];
    }

    /**
     * An object may be an empty Countable, also one of a class that isn't but has a subclass that is. A float may be
     * the int 0, which Psalm doesn't accept for float(0).
     *
     * @param array{Expr, Union} $actual
     * @return list<array{Expr, Assertion, bool}>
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

        return [[$actual[0], new Empty_(), true]];
    }

    /**
     * @param array{Expr, Union} $expected
     * @param array{Expr, Union} $actual
     * @return list<array{Expr, Assertion, bool}>
     */
    private static function notSame(array $expected, array $actual): array
    {
        $value = self::singleValue($expected[1]);

        return $value === null ? [] : [[$actual[0], new IsNotIdentical($value), !$value instanceof TNull]];
    }

    /**
     * @param array{Expr, Union} $haystack
     * @return list<array{Expr, Assertion, bool}>
     */
    private static function notEmpty(array $haystack): array
    {
        return $haystack[1]->isArray() ? [[$haystack[0], new NonEmptyCountable(false), false]] : [];
    }

    /**
     * @param array{Expr, Union} $needle
     * @param array{Expr, Union} $haystack
     * @return list<array{Expr, Assertion, bool}>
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

        return [...$assertions, [$needle[0], new InArray($valueType), $valueType->isNullable()]];
    }

    /**
     * Ints only: PHP juggles null, strings and objects, and assert*OrEqual() compares like assertEquals()
     *
     * @param array{Expr, Union} $limit
     * @param array{Expr, Union} $actual
     * @param 'assertgreaterthan'|'assertgreaterthanorequal'|'assertlessthan'|'assertlessthanorequal' $method
     * @return list<array{Expr, Assertion, bool}>
     */
    private static function bound(array $limit, array $actual, string $method): array
    {
        $bound = self::literalInt($limit[1]);

        return $bound === null || !$actual[1]->isInt() ? [] : [[$actual[0], match ($method) {
            'assertgreaterthan' => new IsGreaterThan($bound),
            'assertgreaterthanorequal' => new IsGreaterThanOrEqualTo($bound),
            'assertlessthan' => new IsLessThan($bound),
            'assertlessthanorequal' => new IsLessThanOrEqualTo($bound),
        }, $method !== 'assertgreaterthan']];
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
