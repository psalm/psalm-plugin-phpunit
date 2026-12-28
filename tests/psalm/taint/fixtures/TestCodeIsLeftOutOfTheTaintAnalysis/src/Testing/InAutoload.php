<?php

// a test suite directory that `autoload` loads

namespace TestCodeIsLeftOutOfTheTaintAnalysis\Testing;

use TestCodeIsLeftOutOfTheTaintAnalysis\Page;

function run(): void
{
    exec(Page::input()); // error: TaintedShell "Detected tainted shell code"
}
