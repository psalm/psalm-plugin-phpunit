<?php

namespace TestCodeIsLeftOutOfTheTaintAnalysis\Tests\Unit;

use TestCodeIsLeftOutOfTheTaintAnalysis\Page;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase
{
    public function testSign(): void
    {
        $page = new Page('another secret written in the code of a test');
        $page->show(Page::input());

        self::assertNotSame('', $page->sign('text'));
    }
}

/** @psalm-suppress TaintedHtml */ // not an unused suppression
echo Page::input();
