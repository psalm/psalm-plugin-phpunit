<?php

// Code of the test suites marked @api may run outside of the command line

namespace CliOnly\ApiCodeTestSuitesMayRunOutsideCommandLine;

use PHPUnit\Framework\TestCase;

final class PreviewTest extends TestCase
{
    public static function render(): string
    {
        return 'preview';
    }
}

final class Page
{
    use CreatesPreview;
}
