<?php

// Library code may use an abstract test case outside the test suites

namespace Internal\LibraryCodeMayUseAbstractTestCaseOutsideTestSuites;

use PHPUnit\Framework\TestCase;

/** @psalm-cli-only */
final class Client
{
  public function send(): void
  {
    \Testing\KernelTestCase::bootKernel();
  }
}
