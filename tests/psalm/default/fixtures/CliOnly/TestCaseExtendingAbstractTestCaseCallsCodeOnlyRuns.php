<?php

// A test case extending an abstract test case calls code that only runs from the command line

namespace CliOnly\TestCaseExtendingAbstractTestCaseCallsCodeOnlyRuns;

use PHPUnit\Framework\TestCase;

/** @psalm-cli-only */
final class ImportCommand
{
    public function handle(): void {}
}

abstract class CommandTestCase extends TestCase
{
    protected function import(): void
    {
        (new ImportCommand())->handle();
    }
}

final class ImportCommandTest extends CommandTestCase
{
    public function testItImports(): void
    {
        $this->import();
        (new ImportCommand())->handle();
    }
}
