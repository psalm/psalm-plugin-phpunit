<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Issue;

use Psalm\FileManipulation;
use Psalm\Issue\CodeIssue;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;

/**
 * @internal
 */
final class FixableIssue
{
    /**
     * Fixes the issue when Psalter runs for it, reports it otherwise.
     *
     * @param list<FileManipulation> $fixes in the analysed file, empty when there is no safe fix
     * @param array<array-key, string> $suppressed_issues
     */
    public static function report(
        AfterClassLikeAnalysisEvent|AfterMethodCallAnalysisEvent $event,
        CodeIssue $issue,
        array $fixes,
        array $suppressed_issues,
    ): void {
        if ($fixes !== [] && $event->getCodebase()->shouldFixIssue($issue, $suppressed_issues)) {
            $event->setFileReplacements([...$event->getFileReplacements(), ...$fixes]);

            return;
        }

        IssueBuffer::accepts($issue, $suppressed_issues, $fixes !== []);
    }
}
