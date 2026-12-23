<?php

// A trait of a test case calls code that only runs from the command line

namespace CliOnly\TraitTestCaseCallsCodeOnlyRunsCommandLine;

use PHPUnit\Framework\TestCase;

/** @psalm-cli-only */
final class ImportCommand
{
    public function handle(): void {}
}

trait ImportsData
{
    protected function import(): void
    {
        (new ImportCommand())->handle();
    }
}

final class ImportCommandTest extends TestCase
{
    use ImportsData;

    public function testItImports(): void
    {
        $this->import();
    }
}
