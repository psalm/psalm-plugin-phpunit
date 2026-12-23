<?php

// A test suite listing files marks only those files

namespace CliOnly\TestSuiteListingFilesMarksOnlyThoseFiles;

use PHPUnit\Framework\TestCase;

final class ExampleTest extends TestCase
{
    public static function applicationBasePath(): string
    {
        return __DIR__;
    }
}
