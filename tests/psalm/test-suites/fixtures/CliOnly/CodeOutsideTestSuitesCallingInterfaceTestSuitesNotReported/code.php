<?php

// Code outside the test suites calling an interface of the test suites is not reported

namespace CliOnly\CodeOutsideTestSuitesCallingInterfaceTestSuitesNotReported;

use PHPUnit\Framework\TestCase;

function runAwardTest(AwardTestContract $test): void
{
    $test->testCanceledMemberKeepsAward();
}
