<?php

// a test suite in a module

namespace TestCodeIsLeftOutOfTheTaintAnalysis\Modules\Invoice\Tests;

use TestCodeIsLeftOutOfTheTaintAnalysis\Page;

exec(Page::input());
