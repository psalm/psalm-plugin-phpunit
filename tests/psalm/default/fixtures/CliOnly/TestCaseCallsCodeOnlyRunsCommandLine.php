<?php

// A test case calls code that only runs from the command line

namespace CliOnly\TestCaseCallsCodeOnlyRunsCommandLine;

use PHPUnit\Framework\TestCase;

/** @psalm-cli-only */
final class ImportCommand
{
    public function handle(): void {}
}

final class ImportCommandTest extends TestCase
{
    public function testItImports(): void
    {
        (new ImportCommand())->handle();
    }
}
