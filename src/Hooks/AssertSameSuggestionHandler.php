<?php

namespace Psalm\PhpUnitPlugin\Hooks;

use function count;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\NodeFinder;
use Psalm\CodeLocation;
use Psalm\FileManipulation;
use Psalm\Internal\FileManipulation\FileManipulationBuffer;
use Psalm\IssueBuffer;
use Psalm\Node\VirtualNode;
use Psalm\PhpUnitPlugin\Issue\UnspecificBooleanAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificCountAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificEqualsAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificNullAssertion;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\Type;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;

/**
 * Suggests the dedicated assertion for assertSame(null|true|false, ...) and assertSame(n, count(...)) in either
 * argument order, and assertSame() over assertEquals() when both arguments are of the same scalar type. Psalter
 * fixes them (see Plugin::getFixableIssues()), a count one only when assertCount() is equivalent.
 */
final class AssertSameSuggestionHandler implements AfterMethodCallAnalysisInterface
{
    private const ASSERT_CLASS_PREFIX = 'phpunit\\framework\\assert::';

    /** @var array<string, array{string, string}> lowercase method name => [name, negation infix] */
    private const SAME_METHODS = [
        'assertsame' => ['assertSame', ''],
        'assertnotsame' => ['assertNotSame', 'Not'],
    ];

    /** @var array<string, array{string, string}> */
    private const EQUALS_METHODS = [
        'assertequals' => ['assertEquals', ''],
        'assertnotequals' => ['assertNotEquals', 'Not'],
    ];

    /** @var array<string, array{string, string}> */
    private const COUNT_METHODS = self::SAME_METHODS + self::EQUALS_METHODS;

    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        $declaringMethodId = \strtolower($event->getDeclaringMethodId());
        $call = $event->getExpr();
        if ($call->isFirstClassCallable()) {
            return;
        }

        $args = $call->getArgs();
        if (\count($args) < 2 || !self::isPositional($args[0]) || !self::isPositional($args[1])) {
            return;
        }

        if (!\str_starts_with($declaringMethodId, self::ASSERT_CLASS_PREFIX)) {
            self::vetoFixes($call, $event);

            return;
        }

        $method = \substr($declaringMethodId, \strlen(self::ASSERT_CLASS_PREFIX));
        [$expected, $actual] = [$args[0]->value, $args[1]->value];
        // assertSame($flag, true), assertSame(count($items), 3): the literal goes first, the count() call last
        $swapped = self::literalName($expected) === null
            && (self::literalName($actual) !== null || self::isCountCall($expected, $event));
        if ($swapped) {
            [$expected, $actual] = [$actual, $expected];
        }
        $literal = self::literalName($expected);
        $fixedName = null;
        $dropLiteral = null;
        $isCountComparison = isset(self::COUNT_METHODS[$method])
            && self::isIntegerCountComparison($expected, $actual, $event);
        $countFix = $isCountComparison
            ? self::countFix($call, 'assert' . self::COUNT_METHODS[$method][1] . 'Count', $swapped, $event)
            : null;
        $source = $event->getStatementsSource();
        // The code of a trait or a loop is analysed several times, the fix must hold for each analysis
        if ($countFix === null && $event->getCodebase()->alter_code && !$call instanceof VirtualNode) {
            FileManipulationBuffer::veto($source->getFilePath(), self::countFixRange($call, ''));
        }

        // assertEquals(true, 1) passes while assertTrue(1) fails, so assertEquals() needs a bool actual
        if (
            $literal !== null
            && (isset(self::SAME_METHODS[$method])
                || ($literal !== 'null'
                    && isset(self::EQUALS_METHODS[$method])
                    && self::scalarFamily($actual, $event) === 'bool'))
        ) {
            [$name, $not] = self::COUNT_METHODS[$method];
            $fixedName = 'assert' . $not . \ucfirst($literal);
            // From the literal to the next argument, or from the previous argument to the literal
            $dropLiteral = $swapped
                ? new FileManipulation($args[0]->getEndFilePos() + 1, $args[1]->getEndFilePos() + 1, '')
                : new FileManipulation($args[0]->getStartFilePos(), $args[1]->getStartFilePos(), '');
            $issueClass = $literal === 'null' ? UnspecificNullAssertion::class : UnspecificBooleanAssertion::class;
            $message = \sprintf(
                'Use %s() instead of %s(%s)',
                $fixedName,
                $name,
                $swapped ? '..., ' . $literal : $literal . ', ...',
            );
        } elseif ($isCountComparison) {
            [$name, $not] = self::COUNT_METHODS[$method];
            $issueClass = UnspecificCountAssertion::class;
            $message = \sprintf(
                'Use assert%sCount() instead of %s(%s)',
                $not,
                $name,
                $swapped ? 'count(...), ...' : '..., count(...)',
            );
        } elseif (
            isset(self::EQUALS_METHODS[$method])
            && ($family = self::scalarFamily($expected, $event)) !== null
            && $family === self::scalarFamily($actual, $event)
        ) {
            [$name, $not] = self::EQUALS_METHODS[$method];
            $fixedName = 'assert' . $not . 'Same';
            $issueClass = UnspecificEqualsAssertion::class;
            $message = \sprintf(
                'Use %s() instead of %s(), both arguments are of type %s',
                $fixedName,
                $name,
                $family,
            );
        } else {
            return;
        }

        $issue = new $issueClass($message, new CodeLocation($source, $call));
        $replacements = $fixedName === null
            ? \array_filter([$countFix])
            : self::replacements($call, $fixedName, $dropLiteral, $event);

        if ($replacements !== [] && $event->getCodebase()->shouldFixIssue($issue, $source->getSuppressedIssues())) {
            $event->setFileReplacements([...$event->getFileReplacements(), ...$replacements]);

            return;
        }

        IssueBuffer::accepts($issue, $source->getSuppressedIssues(), $replacements !== []);
    }

    /**
     * @psalm-mutation-free
     */
    private static function isPositional(Arg $arg): bool
    {
        return !$arg->unpack && $arg->name === null;
    }

    /**
     * @return 'null'|'true'|'false'|null
     * @psalm-mutation-free
     */
    private static function literalName(Expr $expr): ?string
    {
        $name = $expr instanceof ConstFetch ? \strtolower($expr->name->toString()) : null;

        return \in_array($name, ['null', 'true', 'false'], true) ? $name : null;
    }

    /**
     * assertCount() takes an int, while assertSame('2', count(...)) compares strictly and never passes.
     */
    private static function isIntegerCountComparison(
        Expr $expected,
        Expr $actual,
        AfterMethodCallAnalysisEvent $event,
    ): bool {
        $expectedType = $event->getStatementsSource()->getNodeTypeProvider()->getType($expected);

        return $expectedType !== null && $expectedType->isInt() && self::isCountCall($actual, $event);
    }

    /**
     * The scalar type of an expression, when it is one family only. assertEquals() on two values of one scalar
     * type compares them exactly like assertSame() does. Null is not ignored: assertEquals(0, null) passes,
     * assertSame(0, null) does not.
     *
     * @return 'int'|'float'|'string'|'bool'|null
     */
    private static function scalarFamily(Expr $expr, AfterMethodCallAnalysisEvent $event): ?string
    {
        $type = $event->getStatementsSource()->getNodeTypeProvider()->getType($expr);
        if ($type === null) {
            return null;
        }

        return match (true) {
            $type->isInt() => 'int',
            $type->isFloat() => 'float',
            $type->isString() => 'string',
            $type->isBool() || $type->isTrue() || $type->isFalse() => 'bool',
            default => null,
        };
    }

    private static function isGlobalCount(Name $name, AfterMethodCallAnalysisEvent $event): bool
    {
        if ($name->hasAttribute('resolvedName')) {
            return \strtolower((string) $name->getAttribute('resolvedName')) === 'count';
        }

        if (!$name->isUnqualified() || \strtolower($name->toString()) !== 'count') {
            return false;
        }

        $namespaced = (string) $name->getAttribute('namespacedName', 'count');
        if (\strtolower($namespaced) === 'count') {
            return true;
        }

        try {
            $event->getCodebase()->getFunctionStorageForSymbol(
                $event->getStatementsSource()->getFilePath(),
                $namespaced . '()',
            );
        } catch (\UnexpectedValueException) {
            return true;
        }

        return false;
    }

    /**
     * A union receiver such as TestCase|Helper may reach Helper::assertSame(), which has no assertNull().
     */
    private static function onlyReachesAssert(MethodCall|StaticCall $call, AfterMethodCallAnalysisEvent $event): bool
    {
        if ($call instanceof StaticCall) {
            return $call->class instanceof Name;
        }

        $receiver = $event->getStatementsSource()->getNodeTypeProvider()->getType($call->var);

        return $receiver !== null
            && $event->getCodebase()->isTypeContainedByType(
                $receiver,
                new Union([new TNamedObject('PHPUnit\\Framework\\Assert')]),
            );
    }

    /**
     * @return list<FileManipulation>
     */
    private static function replacements(
        MethodCall|StaticCall $call,
        string $fixedName,
        ?FileManipulation $dropLiteral,
        AfterMethodCallAnalysisEvent $event,
    ): array {
        $methodName = $call->name;
        // Virtual calls are skipped: their positions may not be the call's own
        if (
            !$methodName instanceof Identifier
            || $call instanceof VirtualNode
            || !self::onlyReachesAssert($call, $event)
        ) {
            return [];
        }

        $rename = new FileManipulation($methodName->getStartFilePos(), $methodName->getEndFilePos() + 1, $fixedName);

        return $dropLiteral === null ? [$rename] : [$rename, $dropLiteral];
    }

    /**
     * A trait may be used by a test case and by a class with an assertSame() of its own
     */
    private static function vetoFixes(MethodCall|StaticCall $call, AfterMethodCallAnalysisEvent $event): void
    {
        $name = $call->name;
        if (
            !$event->getCodebase()->alter_code
            || $call instanceof VirtualNode
            || !$name instanceof Identifier
            || !isset(self::COUNT_METHODS[$name->toLowerString()])
        ) {
            return;
        }

        [$first, $second] = $call->getArgs();
        $path = $event->getStatementsSource()->getFilePath();
        foreach ([
            [$name->getStartFilePos(), $second->value->getEndFilePos() + 1],
            [$name->getStartFilePos(), $name->getEndFilePos() + 1],
            [$first->getStartFilePos(), $second->getStartFilePos()],
            [$first->getEndFilePos() + 1, $second->getEndFilePos() + 1],
        ] as [$start, $end]) {
            FileManipulationBuffer::veto($path, new FileManipulation($start, $end, ''));
        }
    }

    private static function countFixRange(MethodCall|StaticCall $call, string $replacement): FileManipulation
    {
        $end = $call->getArgs()[1]->value->getEndFilePos() + 1;

        return new FileManipulation($call->name->getStartFilePos(), $end, $replacement);
    }

    /**
     * assertCount() accepts more than count() does (any Traversable), and calls count() after the evaluation of all its
     * arguments.
     */
    private static function countFix(
        MethodCall|StaticCall $call,
        string $fixedName,
        bool $swapped,
        AfterMethodCallAnalysisEvent $event,
    ): ?FileManipulation {
        $args = $call->getArgs();
        // Not the positions of the Arg nodes, which include parentheses and the comments in them
        [$first, $second] = [$args[0]->value, $args[1]->value];
        [$expected, $count] = $swapped ? [$second, $first] : [$first, $second];
        $counted = $count instanceof MethodCall
            ? $count->var
            : ($count instanceof FuncCall ? $count->getArgs()[0]->value : null);
        $codebase = $event->getCodebase();
        $source = $event->getStatementsSource();
        $nodes = $source->getNodeTypeProvider();
        $type = $counted === null ? null : $nodes->getType($counted);
        $countable = Type::combineUnionTypes(Type::getArray(), new Union([new TNamedObject('Countable')]));
        if (
            $counted === null
            || $type === null
            || !$codebase->isTypeContainedByType($type, $countable)
            || $nodes->getType($count)?->isInt() !== true
            || self::replacements($call, $fixedName, null, $event) === []
        ) {
            return null;
        }

        $isActive = static fn(Arg $message): bool => $message->unpack || !self::isInert($message->value, $event);
        $isMessageSafe = $codebase->isTypeContainedByType($type, Type::getArray())
            || \array_filter(\array_slice($args, 2), $isActive) === [];
        $code = $codebase->getFileContents($source->getFilePath());
        $countedCode = self::countedCode($count, $counted, $code);
        $end = isset($args[2]) ? $args[2]->getStartFilePos() : $call->getEndFilePos() + 1;
        // A comment would end up next to the other argument
        $canSwap = ($expected instanceof Int_ || (self::isInert($expected, $event) && $counted instanceof Variable))
            && \preg_match('~//|/\*|#~', self::slice($code, $call->name->getEndFilePos() + 1, $end)) !== 1;
        if ($countedCode === null || !$isMessageSafe || ($swapped && !$canSwap)) {
            return null;
        }

        return self::countFixRange(
            $call,
            $fixedName
                . self::slice($code, $call->name->getEndFilePos() + 1, $first->getStartFilePos())
                . self::slice($code, $expected->getStartFilePos(), $expected->getEndFilePos() + 1)
                . self::slice($code, $first->getEndFilePos() + 1, $second->getStartFilePos())
                . $countedCode,
        );
    }

    /**
     * @return string|null null when the count() call has comments, which would be lost
     */
    private static function countedCode(Expr $count, Expr $counted, string $code): ?string
    {
        $before = self::slice($code, $count->getStartFilePos(), $counted->getStartFilePos());
        $value = self::slice($code, $counted->getStartFilePos(), $counted->getEndFilePos() + 1);
        $after = self::slice($code, $counted->getEndFilePos() + 1, $count->getEndFilePos() + 1);
        $call = $count instanceof MethodCall ? '~^(\)*)\s*->\s*count\s*\(\s*\)$~i' : '~^()\s*,?\s*\)$~';
        if (\preg_match($call, $after, $closing) !== 1) {
            return null;
        }

        return $count instanceof MethodCall
            ? $before . $value . $closing[1]
            : (\preg_match('~^[\w\\\\]+\s*\(\s*$~', $before) === 1 ? $value : null);
    }

    private static function slice(string $code, int $start, int $end): string
    {
        return \substr($code, $start, $end - $start);
    }

    /**
     * Whether the evaluation of the expression, and its conversion to a string, run no other code
     */
    private static function isInert(Expr $expr, AfterMethodCallAnalysisEvent $event): bool
    {
        return (new NodeFinder())->findFirst([$expr], static fn(Node $node): bool => match (true) {
            $node instanceof Node\Scalar, $node instanceof ConstFetch, $node instanceof Expr\ClassConstFetch,
            $node instanceof Variable, $node instanceof Expr\BinaryOp\Concat => self::scalarFamily($node, $event) === null,
            default => $node instanceof Expr,
        }) === null;
    }

    private static function isCountCall(Expr $expr, AfterMethodCallAnalysisEvent $event): bool
    {
        if ($expr instanceof FuncCall) {
            return $expr->name instanceof Name
                && self::isGlobalCount($expr->name, $event)
                && !$expr->isFirstClassCallable()
                && \count($expr->getArgs()) === 1
                && !$expr->getArgs()[0]->unpack;
        }

        $isCountMethodCall = $expr instanceof MethodCall
            && $expr->name instanceof Identifier
            && \strtolower($expr->name->name) === 'count'
            && !$expr->isFirstClassCallable()
            && $expr->getArgs() === [];
        if (!$isCountMethodCall) {
            return false;
        }

        $codebase = $event->getCodebase();
        $receiver = $event->getStatementsSource()->getNodeTypeProvider()->getType($expr->var);
        if ($receiver === null) {
            return false;
        }

        foreach ($receiver->getAtomicTypes() as $atomic) {
            if (!$atomic instanceof TNamedObject) {
                return false;
            }

            $isCountable = \strtolower($atomic->value) === 'countable'
                || $codebase->classImplements($atomic->value, 'Countable')
                || ($codebase->interfaceExists($atomic->value)
                    && $codebase->interfaceExtends($atomic->value, 'Countable'));
            if (!$isCountable) {
                return false;
            }
        }

        return true;
    }
}
