<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Fix;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use Psalm\FileManipulation;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\Type;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;

/**
 * Rewrites assertSame(3, count($items)) and assertSame(3, $items->count()) to assertCount(3, $items).
 *
 * @internal
 */
final class AssertCountFix
{
    public static function of(
        MethodCall|StaticCall $assertion,
        Expr $count,
        string $name,
        AfterMethodCallAnalysisEvent $event,
    ): ?FileManipulation {
        $source = $event->getStatementsSource();
        $codebase = $event->getCodebase();
        $counted = match (true) {
            $count instanceof MethodCall => $count->var,
            $count instanceof FuncCall => $count->getArgs()[0]->value,
            default => null,
        };
        $type = $counted === null ? null : $source->getNodeTypeProvider()->getType($counted);
        // assertCount() also accepts a Traversable, which count() rejects
        $countable = Type::combineUnionTypes(Type::getArray(), new Union([new TNamedObject('Countable')]));
        if (
            $counted === null
            || $type === null
            || !$codebase->isTypeContainedByType($type, $countable)
            // The types in a trait differ by the class using it
            || !$source instanceof StatementsAnalyzer
            || $source->isInTrait()
        ) {
            return null;
        }

        $start = $assertion->name->getStartFilePos();
        $end = $count->getEndFilePos() + 1;
        $code = \substr($codebase->getFileContents($source->getFilePath()), 0, $end);
        if (\preg_match('~//|/\*|#~', \substr($code, $start)) === 1) {
            return null;
        }

        $nameEnd = $assertion->name->getEndFilePos() + 1;
        $countedEnd = $counted->getEndFilePos() + 1;
        if ($count instanceof MethodCall) {
            // (clone $items)->count(): the parentheses are not part of the counted expression
            $countedStart = $count->getStartFilePos();
            $countedEnd += \strspn($code, " \t\r\n)", $countedEnd);
        } else {
            $countedStart = $counted->getStartFilePos();
        }

        return new FileManipulation(
            $start,
            $end,
            $name
                . \substr($code, $nameEnd, $count->getStartFilePos() - $nameEnd)
                . \rtrim(\substr($code, $countedStart, $countedEnd - $countedStart)),
        );
    }
}
