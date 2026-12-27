<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Fix;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use Psalm\FileManipulation;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\Node\VirtualNode;
use Psalm\PhpUnitPlugin\Hooks\AssertSameSuggestionHandler;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;

/**
 * Rewrites assertEmpty($value) and assertNotEmpty($value) to the precise assertion, e.g. assertSame(0, $value).
 *
 * @internal
 */
final class EmptyAssertionFix
{
    /**
     * @param string $inserted the code of the argument that goes before the asserted value, may be empty
     */
    public static function of(
        MethodCall|StaticCall $assertion,
        string $name,
        string $inserted,
        AfterMethodCallAnalysisEvent $event,
    ): ?FileManipulation {
        $source = $event->getStatementsSource();
        if (
            // The positions of a virtual call (nullsafe) may not be its own
            $assertion instanceof VirtualNode
            // A virtual name stands for a dynamic one, which the edit would break
            || $assertion->name instanceof VirtualNode
            // The types in a trait differ by the class using it
            || !$source instanceof StatementsAnalyzer
            || $source->isInTrait()
            || !AssertSameSuggestionHandler::onlyReachesAssert($assertion, $event)
        ) {
            return null;
        }

        $nameEnd = $assertion->name->getEndFilePos() + 1;
        $valueStart = $assertion->getArgs()[0]->getStartFilePos();
        $code = $event->getCodebase()->getFileContents($source->getFilePath());

        return new FileManipulation(
            $assertion->name->getStartFilePos(),
            $valueStart,
            $name
                . \substr($code, $nameEnd, $valueStart - $nameEnd)
                . ($inserted === '' ? '' : $inserted . ', '),
        );
    }
}
