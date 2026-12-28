<?php

// Code requiring a test case only runs from the command line, other code using one is reported

namespace CliOnly\CodeRequiringTestCaseOnlyRunsCommandLineOtherCodeUsing;

use PHPUnit\Framework\TestCase;

final class ExampleTest extends TestCase
{
    public static function basePath(): string
    {
        return __DIR__;
    }

    /** @psalm-impure */
    public function render(): void
    {
        print_r($_GET);
    }
}

/** @psalm-impure */
function render(ExampleTest $test): void
{
    $test->render();
    print_r($_GET);
}

/** @psalm-impure */
function renderIfGiven(?ExampleTest $test): void
{
    $test?->render();
    // error: TaintedHtml "Detected tainted HTML"
    // error: TaintedTextWithQuotes "Detected tainted text with possible quotes"
    print_r($_GET);
}

function create(): ExampleTest
{
    // error: CliOnlyCall "The class CliOnly\CodeRequiringTestCaseOnlyRunsCommandLineOtherCodeUsing\ExampleTest only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first"
    // error: InternalMethod "Constructor PHPUnit\Framework\TestCase::__construct is internal to PHPUnit but called from CliOnly\CodeRequiringTestCaseOnlyRunsCommandLineOtherCodeUsing\create"
    return new ExampleTest('render');
}

function basePath(): string
{
    // error: CliOnlyCall "The method CliOnly\CodeRequiringTestCaseOnlyRunsCommandLineOtherCodeUsing\ExampleTest::basePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first"
    return ExampleTest::basePath();
}
