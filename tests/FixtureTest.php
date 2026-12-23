<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Tests;

use PHPUnit\Framework\TestCase;

final class FixtureTest extends TestCase
{
    /** Psalm drops every tag after the first one of a single-line docblock, so a fixture would not test the others. */
    public function testEachDocblockTagIsOnItsOwnLine(): void
    {
        $problems = [];
        $files = new \RegexIterator(
            new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__, \FilesystemIterator::SKIP_DOTS)),
            '~/(?:psalm|phpt|psalter)/.+\.phpt?$~',
        );

        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            foreach ((array) \file($file->getPathname()) as $index => $line) {
                if (\preg_match('~/\*\*(?:(?!\*/).)*?\s@[\w-]+(?:(?!\*/).)*?\s@[\w-]+~', (string) $line) === 1) {
                    $problems[] = $file->getPathname() . ':' . ($index + 1);
                }
            }
        }

        self::assertSame([], $problems);
    }
}
