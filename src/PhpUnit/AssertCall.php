<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\PhpUnit;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Psalm\Node\VirtualNode;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;

/**
 * A call of an assertion of PHPUnit\Framework\Assert.
 *
 * @internal
 */
final class AssertCall
{
    private const CLASS_PREFIX = 'phpunit\\framework\\assert::';

    /** @return string|null the lowercase name of the assertion, null for a method that Assert does not declare */
    public static function name(AfterMethodCallAnalysisEvent $event): ?string
    {
        $method_id = \strtolower($event->getDeclaringMethodId());

        return \str_starts_with($method_id, self::CLASS_PREFIX)
            ? \substr($method_id, \strlen(self::CLASS_PREFIX))
            : null;
    }

    /** Whether the call can be edited to call another assertion. */
    public static function isEditable(MethodCall|StaticCall $call, AfterMethodCallAnalysisEvent $event): bool
    {
        // The positions of a virtual call (nullsafe) may not be its own.
        // A virtual name stands for a dynamic one, which the edit would break.
        return !$call instanceof VirtualNode
            && !$call->name instanceof VirtualNode
            && self::onlyReachesAssert($call, $event);
    }

    /**
     * A union receiver such as TestCase|Helper may reach Helper::assertSame(), which has no assertNull().
     */
    public static function onlyReachesAssert(MethodCall|StaticCall $call, AfterMethodCallAnalysisEvent $event): bool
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

    public static function isCount(Expr $expr, AfterMethodCallAnalysisEvent $event): bool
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
}
