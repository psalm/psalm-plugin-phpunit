<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\PhpUnit;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use Psalm\DocComment;

final class DocblockSpecials
{
    /**
     * Matches every tag that used to be PHPUnit metadata (the keys of DocblockMetadataHandler::ATTRIBUTES) by its
     * first letters, in any case.
     */
    private const TAGS = '/@(?:after|backup|before|covers|dataProvider|depends|doesNotPerformAssertions|exclude|group'
        . '|large|medium|postCondition|preCondition|preserveGlobalState|requires|run|small|test|ticket|uses)/i';

    /** @return array<string, list<int>> tag => file lines, for a docblock that may hold PHPUnit metadata */
    public static function of(Node $node): array
    {
        $docblock = $node->getDocComment();
        if ($docblock === null || !self::mayHoldTags($node)) {
            return [];
        }

        $lines = [];
        foreach (DocComment::parsePreservingLength($docblock, true)->tags as $tag => $values) {
            foreach ($values as $offset => $_) {
                // Psalm keys tags by absolute file offset, which is useless for issue locations.
                $lines[$tag][] = $docblock->getStartLine()
                    + \substr_count($docblock->getText(), "\n", 0, $offset - $docblock->getStartFilePos());
            }
        }

        return $lines;
    }

    /** @return list<string> the providers PHPUnit 11 and older read, as `method` or `Class::method` */
    public static function dataProviders(ClassMethod $method): array
    {
        \preg_match_all(
            '/@dataProvider\s+([\w.:\\\\\x7f-\xff-]+)/',
            $method->getDocComment()?->getText() ?? '',
            $matches,
        );

        return $matches[1];
    }

    /** Whether PHPUnit 11 and older run the method before each test because of its docblock. */
    public static function hasBeforeTag(ClassMethod $method): bool
    {
        return \preg_match('/@before\b/', $method->getDocComment()?->getText() ?? '') === 1;
    }

    /** Whether the docblock of the node may hold PHPUnit metadata. Without it, of() finds nothing. */
    public static function mayHoldTags(Node $node): bool
    {
        // Psalm's DocblockParser removes every \r before it reads a tag
        $docblock = \str_replace("\r", '', $node->getDocComment()?->getText() ?? '');

        return \preg_match(self::TAGS, $docblock) === 1;
    }
}
