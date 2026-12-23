<?php

// Without a phpunit.xml a file calling a test case is reported

namespace CliOnly\WithoutPhpunitXmlFileCallingTestCaseReported;

use PHPUnit\Framework\TestCase;

final class ExampleTest extends TestCase
{
    public static function applicationBasePath(): string
    {
        return __DIR__;
    }
}
