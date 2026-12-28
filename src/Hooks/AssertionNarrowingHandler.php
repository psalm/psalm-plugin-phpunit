<?php

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\NodeFinder;
use Psalm\Codebase;
use Psalm\Context;
use Psalm\Internal\Analyzer\Statements\Expression\ExpressionIdentifier;
use Psalm\Internal\Analyzer\Statements\ExpressionAnalyzer;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\Internal\Type\Comparator\UnionTypeComparator;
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
use Psalm\Storage\Assertion\HasAtLeastCount;
use Psalm\Storage\Assertion\HasExactCount;
use Psalm\Storage\Assertion\InArray;
use Psalm\Storage\Assertion\IsGreaterThan;
use Psalm\Storage\Assertion\IsGreaterThanOrEqualTo;
use Psalm\Storage\Assertion\IsLessThan;
use Psalm\Storage\Assertion\IsLessThanOrEqualTo;
use Psalm\Storage\Assertion\IsNotIdentical;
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
        'assertsame' => true,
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
            'assertsame' => self::same($event->getCodebase(), $first[1], $second[0]),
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
        $outdated = null;
        foreach ($assertions as [$expr, $assertion, $nullPasses]) {
            $varId = self::hasKnownOffsets($expr, $nullPasses, $source)
                ? self::varId($expr, $context->self, $source)
                : null;
            if ($varId !== null) {
                $newTypes[$varId][] = [$assertion];
            }

            // If both operands read properties, either may have changed: narrow only the haystack, which comes first
            $outdated ??= (new NodeFinder())->findFirst(
                $expr,
                static fn(Node $node): bool => $node instanceof PropertyFetch
                    || $node instanceof NullsafePropertyFetch
                    || $node instanceof StaticPropertyFetch,
            ) === null ? null : [$expr, $varId, $assertion];
        }

        if ($newTypes === [] || self::reconcile($newTypes, $context, $context, $source) || $outdated === null) {
            return;
        }

        // The assertion always fails for the known type. A call may have changed the property where Psalm can't see it:
        // narrow what a new read of the property gives. If that fails too, a docblock is wrong: keep the known type.
        [$property, $varId, $assertion] = $outdated;
        // The key assertions assert on the array
        $property = $property instanceof VirtualArrayDimFetch ? $property->var : $property;
        if ($varId === null || (!$property instanceof PropertyFetch && !$property instanceof StaticPropertyFetch)) {
            return;
        }

        $propertyId = (string) self::varId($property, $context->self, $source);
        $known = $context->vars_in_scope[$propertyId] ?? null;
        if ($known === null) {
            return;
        }

        $declared = clone $context;
        $declared->remove($propertyId);
        // Removing the property detaches it from its references: later writes through them would be missed
        if ($declared->references_in_scope !== $context->references_in_scope) {
            return;
        }

        IssueBuffer::startRecording();
        ExpressionAnalyzer::analyze($source, clone $property, $declared);
        IssueBuffer::clearRecordingLevel();
        IssueBuffer::stopRecording();

        $builder = ($declared->vars_in_scope[$propertyId] ?? $known)->getBuilder();
        foreach (['null', 'false'] as $type) {
            if (!$known->hasType($type)) {
                $builder->removeType($type);
            }
        }

        $newTypes = [];
        if ($known->isArray() && !$builder->isArray()) {
            // An array whose items changed is still an array. A declared array needs no assertion, which
            // would turn a class-string-map into never.
            $newTypes[$propertyId][] = [new IsType(new TArray([Type::getArrayKey(), Type::getMixed()]))];
        } elseif (!$builder->isSingleAtomic()) {
            // The test may have excluded some of the types before
            return;
        }
        $newTypes[$varId][] = [$assertion];
        $declared->vars_in_scope[$propertyId] = $builder->freeze();

        self::reconcile($newTypes, $declared, $context, $source);
    }

    /**
     * @param array<string, non-empty-list<array{Assertion}>> $newTypes
     * @return bool false if the assertions contradict the known types: the context stays the same then
     */
    private static function reconcile(
        array $newTypes,
        Context $known,
        Context $context,
        StatementsAnalyzer $source,
    ): bool {
        $changed = [];
        // No code location: a redundant or impossible assertion is not an issue of the test
        [$types, $references] = Reconciler::reconcileKeyedTypes(
            $newTypes,
            [],
            $known->vars_in_scope,
            $known->references_in_scope,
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

        $kept = [];
        foreach ($newTypes as $varId => $assertions) {
            foreach ($assertions as [$assertion]) {
                $assertion = self::kept($varId, $assertion, $source);
                if ($assertion !== null) {
                    $kept[$varId][] = [$assertion];
                }
            }
        }

        if ($kept !== $newTypes) {
            return self::reconcile($kept, $known, $context, $source);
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
     * What an assertion says about the number of items of a property, or of a variable a closure captured by
     * reference, may stop being true with the next call. Only a minimum is kept, as tests mostly add items.
     */
    private static function kept(string $varId, Assertion $assertion, StatementsAnalyzer $source): ?Assertion
    {
        $mayChange = \str_contains($varId, '->')
            || \str_contains($varId, '::$')
            || $source->isCapturedByReference(\explode('[', $varId)[0]);

        return match (true) {
            !$mayChange => $assertion,
            $assertion instanceof HasExactCount => new HasAtLeastCount($assertion->count),
            $assertion instanceof DoesNotHaveExactCount,
            $assertion instanceof NotNonEmptyCountable,
            $assertion instanceof Empty_,
            $assertion instanceof ArrayKeyDoesNotExist => null,
            default => $assertion,
        };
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
     * An actual value that isn't null has not stopped at a `?->`. Only the first object of a chain is narrowed.
     *
     * @return list<array{Expr, Assertion, bool}>
     */
    private static function same(Codebase $codebase, Union $expected, Expr $actual): array
    {
        $object = null;
        $isCalled = false;
        while ($actual instanceof PropertyFetch
            || $actual instanceof NullsafePropertyFetch
            || $actual instanceof MethodCall
            || $actual instanceof NullsafeMethodCall
            || $actual instanceof ArrayDimFetch
        ) {
            $isCalled = $isCalled || $actual instanceof MethodCall || $actual instanceof NullsafeMethodCall;
            if ($actual instanceof NullsafePropertyFetch || $actual instanceof NullsafeMethodCall) {
                $object = $actual->var;
            }

            $actual = $actual->var;
        }

        // A method may set the property its object was read from to null
        return $object === null
            || ($isCalled && !$object instanceof Variable)
            || UnionTypeComparator::canExpressionTypesBeIdentical($codebase, $expected, Type::getNull())
                ? []
                : [[$object, new IsNotIdentical(new TNull()), false]];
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
