<?php

// a file that a wildcard in the directory of a test suite matches, which PHPUnit ignores

namespace TestCodeIsLeftOutOfTheTaintAnalysis\Packages\Web;

use TestCodeIsLeftOutOfTheTaintAnalysis\Page;

exec(Page::input()); // error: TaintedShell "Detected tainted shell code"
