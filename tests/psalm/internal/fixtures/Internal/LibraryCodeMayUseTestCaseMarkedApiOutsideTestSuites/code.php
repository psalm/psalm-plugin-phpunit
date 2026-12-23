<?php

// Library code may use a test case marked @api outside the test suites

namespace Internal\LibraryCodeMayUseTestCaseMarkedApiOutsideTestSuites;

use PHPUnit\Framework\TestCase;

/** @psalm-cli-only */
final class Client
{
  public function send(): void
  {
    \Testing\LogTestCase::getRecord();
  }
}
