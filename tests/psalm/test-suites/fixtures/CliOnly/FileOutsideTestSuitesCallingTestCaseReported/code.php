<?php

// A file outside the test suites calling a test case is reported

namespace CliOnly\FileOutsideTestSuitesCallingTestCaseReported;

use PHPUnit\Framework\TestCase;

final class ExampleTest extends TestCase
{
    public static function applicationBasePath(): string
    {
        return __DIR__;
    }
}
