<?php

// A test case implements an interface of the test suites

namespace CliOnly\TestCaseImplementsInterfaceTestSuites;

use PHPUnit\Framework\TestCase;

final class AwardTest extends TestCase implements AwardTestContract
{
    #[\Override]
    public function testCanceledMemberKeepsAward(): void
    {
        $this->assertTrue(true);
    }
}
