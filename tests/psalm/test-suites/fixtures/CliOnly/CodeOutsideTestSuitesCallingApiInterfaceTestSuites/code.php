<?php

// Code outside the test suites calling an @api interface of the test suites is not reported

namespace CliOnly\CodeOutsideTestSuitesCallingApiInterfaceTestSuites;

use PHPUnit\Framework\TestCase;

function runAwardTest(AwardTestContract $test): void
{
    $test->testCanceledMemberKeepsAward();
}
