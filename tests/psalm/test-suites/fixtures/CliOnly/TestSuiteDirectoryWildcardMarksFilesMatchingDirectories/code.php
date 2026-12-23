<?php

// A test suite directory with a wildcard marks the files of the matching directories

namespace CliOnly\TestSuiteDirectoryWildcardMarksFilesMatchingDirectories;

use PHPUnit\Framework\TestCase;

final class ExampleTest extends TestCase
{
    public static function applicationBasePath(): string
    {
        return __DIR__;
    }
}
