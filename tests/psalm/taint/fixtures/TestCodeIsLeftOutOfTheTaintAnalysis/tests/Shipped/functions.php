<?php

// a test suite directory with a file that `autoload` loads

namespace TestCodeIsLeftOutOfTheTaintAnalysis\Tests\Shipped;

use TestCodeIsLeftOutOfTheTaintAnalysis\Page;

function run(): void
{
    exec(Page::input()); // error: TaintedShell "Detected tainted shell code"
}
