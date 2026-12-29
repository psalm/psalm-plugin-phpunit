<?php

// a test suite directory that may hold production code

namespace TestCodeIsLeftOutOfTheTaintAnalysis\Modules;

use TestCodeIsLeftOutOfTheTaintAnalysis\Page;

function run(): void
{
    exec(Page::input()); // error: TaintedShell "Detected tainted shell code"
}
