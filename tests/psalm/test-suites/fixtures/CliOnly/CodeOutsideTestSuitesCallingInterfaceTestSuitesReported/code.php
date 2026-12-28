<?php

// Code outside the test suites calling an interface of the test suites is reported

namespace CliOnly\CodeOutsideTestSuitesCallingInterfaceTestSuitesReported;

use PHPUnit\Framework\TestCase;

function runAwardTest(AwardTestContract $test): void
{
    // error: CliOnlyCall "The method CliOnly\CodeOutsideTestSuitesCallingInterfaceTestSuitesReported\AwardTestContract::testCanceledMemberKeepsAward() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first"
    $test->testCanceledMemberKeepsAward();
}
