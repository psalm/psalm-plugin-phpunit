<?php

// A test suite file calls a test case at top level and in a closure

namespace CliOnly\TestSuiteFileCallsTestCaseTopLevelClosure;

use PHPUnit\Framework\TestCase;

final class ExampleTest extends TestCase
{
    public static function applicationBasePath(): string
    {
        return __DIR__;
    }
}
