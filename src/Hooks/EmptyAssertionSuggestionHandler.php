<?php

namespace Psalm\PhpUnitPlugin\Hooks;

use function count;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Identifier;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\IssueBuffer;
use Psalm\PhpUnitPlugin\Fix\EmptyAssertionFix;
use Psalm\PhpUnitPlugin\Issue\UnspecificEmptyAssertion;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\Type\Atomic;
use Psalm\Type\Atomic\Scalar;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TBool;
use Psalm\Type\Atomic\TClosedResource;
use Psalm\Type\Atomic\TClosure;
use Psalm\Type\Atomic\TInt;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Atomic\TNonDecimalIntString;
use Psalm\Type\Atomic\TNonEmptyNonspecificLiteralString;
use Psalm\Type\Atomic\TNonEmptyString;
use Psalm\Type\Atomic\TNull;
use Psalm\Type\Atomic\TResource;
use Psalm\Type\Atomic\TTemplateParam;
use Psalm\Type\Union;

/**
 * Suggests a precise assertion over assertEmpty() and assertNotEmpty() when only one value of the argument's type
 * is falsy, and the replacement narrows the argument no less than the original call. Psalter fixes them.
 */
final class EmptyAssertionSuggestionHandler implements AfterMethodCallAnalysisInterface
{
    private const ASSERT_CLASS_PREFIX = 'phpunit\\framework\\assert::';

    /**
     * Lowercase method name => [name, the only falsy value => [replacement, code of the argument to insert]].
     * "bool" stands for false in an argument that is a bool. A missing value would narrow less.
     */
    private const ASSERTIONS = [
        'assertempty' => ['assertEmpty', [
            'null' => ['assertNull', ''],
            'false' => ['assertFalse', ''],
            '0' => ['assertSame', '0'],
            "''" => ['assertSame', "''"],
            "'0'" => ['assertSame', "'0'"],
            '[]' => ['assertCount', '0'],
        ]],
        'assertnotempty' => ['assertNotEmpty', [
            'null' => ['assertNotNull', ''],
            'bool' => ['assertTrue', ''],
            'false' => ['assertNotFalse', ''],
            '0' => ['assertNotSame', '0'],
        ]],
    ];

    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        $call = $event->getExpr();
        $methodName = $call->name;
        if (!$methodName instanceof Identifier || $call->isFirstClassCallable()) {
            return;
        }

        [$name, $replacements] = self::ASSERTIONS[$methodName->toLowerString()] ?? [null, []];
        $arg = $call->getArgs()[0] ?? null;
        if (
            $name === null
            || $arg === null
            || $arg->unpack
            || $arg->name !== null
            || !\str_starts_with(\strtolower($event->getDeclaringMethodId()), self::ASSERT_CLASS_PREFIX)
        ) {
            return;
        }

        $value = self::onlyFalsyValue($arg->value, $name === 'assertNotEmpty', $event);
        $replacement = $value === null ? null : $replacements[$value] ?? null;
        if ($replacement === null) {
            return;
        }

        [$method, $inserted] = $replacement;
        $source = $event->getStatementsSource();
        $issue = new UnspecificEmptyAssertion(
            \sprintf('Use %s(%s) instead of %s()', $method, $inserted === '' ? '' : $inserted . ', ...', $name),
            new CodeLocation($source, $call),
        );
        $fix = EmptyAssertionFix::of($call, $method, $inserted, $event);

        if ($fix !== null && $event->getCodebase()->shouldFixIssue($issue, $source->getSuppressedIssues())) {
            $event->setFileReplacements([...$event->getFileReplacements(), $fix]);

            return;
        }

        IssueBuffer::accepts($issue, $source->getSuppressedIssues(), $fix !== null);
    }

    /**
     * The key into ASSERTIONS for the argument, null when more than one value or an unknown one may be falsy.
     */
    private static function onlyFalsyValue(Expr $expr, bool $isNot, AfterMethodCallAnalysisEvent $event): ?string
    {
        // An undefined offset is empty, but its type does not say it may be undefined.
        // assertSame(0, count(...)) is an UnspecificCountAssertion.
        if ($expr instanceof ArrayDimFetch || AssertSameSuggestionHandler::isCountCall($expr, $event)) {
            return null;
        }

        $type = $event->getStatementsSource()->getNodeTypeProvider()->getType($expr);
        // assertFalse(false) and assertSame(0, 0) would be a RedundantCondition
        if ($type === null || $type->isAlwaysFalsy()) {
            return null;
        }

        $values = self::falsyValues($type, $event->getCodebase());
        if ($values === null || \count($values) !== 1) {
            return null;
        }

        return match ($values[0]) {
            'false' => $isNot && $type->isBool() ? 'bool' : 'false',
            // assertNotSame(0) would not keep an int range or literal
            '0' => $isNot && !self::isPlainInt($type) ? null : '0',
            // assertCount() takes no scalar
            '[]' => $type->isArray() ? '[]' : null,
            default => $values[0],
        };
    }

    /**
     * @return list<string>|null the falsy values of the type as PHP code, null when unknown
     */
    private static function falsyValues(Union $type, Codebase $codebase): ?array
    {
        if ($type->possibly_undefined || $type->possibly_undefined_from_try) {
            return null;
        }

        $values = [];
        foreach ($type->getAtomicTypes() as $atomic) {
            $atomicValues = $atomic instanceof TTemplateParam && $atomic->extra_types === []
                ? self::falsyValues($atomic->as, $codebase)
                : self::falsyValuesOfAtomic($atomic, $codebase);
            if ($atomicValues === null) {
                return null;
            }

            $values = [...$values, ...$atomicValues];
        }

        return \array_values(\array_unique($values));
    }

    /**
     * @return list<string>|null
     */
    private static function falsyValuesOfAtomic(Atomic $atomic, Codebase $codebase): ?array
    {
        return match (true) {
            $atomic instanceof TNull => ['null'],
            $atomic instanceof TResource, $atomic instanceof TClosedResource, $atomic instanceof TClosure => [],
            $atomic instanceof TNamedObject => self::isNeverEmpty($atomic, $codebase) ? [] : null,
            $atomic instanceof Scalar && $atomic->isTruthy() => [],
            $atomic instanceof TBool => ['false'],
            $atomic instanceof TInt => ['0'],
            $atomic instanceof TLiteralString => [\var_export($atomic->value, true)],
            $atomic instanceof TNonEmptyString, $atomic instanceof TNonEmptyNonspecificLiteralString => ["'0'"],
            $atomic instanceof TNonDecimalIntString => ["''"],
            $atomic instanceof TArray, $atomic instanceof TKeyedArray => $atomic->isTruthy() ? [] : ['[]'],
            default => null,
        };
    }

    /**
     * A subclass may be Countable, so only closures, enums and natively final classes of the project are known.
     */
    private static function isNeverEmpty(TNamedObject $object, Codebase $codebase): bool
    {
        if (\strtolower($object->value) === 'closure') {
            return true;
        }

        $storage = $codebase->classlikes->getStorageFor($object->value);

        return $storage !== null
            && $object->extra_types === []
            && $storage->user_defined
            && ($storage->is_enum || ($storage->final && !$storage->final_from_docblock))
            && !isset($storage->class_implements['countable'])
            && \array_intersect_key($storage->parent_classes, ['emptyiterator' => true, 'gmp' => true]) === [];
    }

    private static function isPlainInt(Union $type): bool
    {
        foreach ($type->getAtomicTypes() as $atomic) {
            if ($atomic::class !== TInt::class && !$atomic->isTruthy()) {
                return false;
            }
        }

        return true;
    }
}
