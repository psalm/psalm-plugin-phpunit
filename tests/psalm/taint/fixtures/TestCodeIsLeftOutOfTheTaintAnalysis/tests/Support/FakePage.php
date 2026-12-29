<?php

// outside the test suites, in the `tests` directory that holds them

namespace TestCodeIsLeftOutOfTheTaintAnalysis\Tests\Support;

use TestCodeIsLeftOutOfTheTaintAnalysis\OnlyUsedByTests;
use TestCodeIsLeftOutOfTheTaintAnalysis\Page;

final class FakePage
{
    use OnlyUsedByTests;

    public function show(): void
    {
        (new Page('a secret written in the code of a test'))->show(Page::input());
    }
}
