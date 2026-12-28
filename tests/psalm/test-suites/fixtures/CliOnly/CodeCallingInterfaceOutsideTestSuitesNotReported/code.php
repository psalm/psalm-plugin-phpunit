<?php

// Code calling an interface outside the test suites is not reported

namespace CliOnly\CodeCallingInterfaceOutsideTestSuitesNotReported;

use PHPUnit\Framework\TestCase;

function runAwardTest(AwardTestContract $test): void
{
    $test->testCanceledMemberKeepsAward();
}
