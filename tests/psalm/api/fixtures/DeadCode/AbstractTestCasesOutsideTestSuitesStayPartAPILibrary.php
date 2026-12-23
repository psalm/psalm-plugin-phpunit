<?php

// Abstract test cases outside the test suites stay part of the API of a library

namespace DeadCode\AbstractTestCasesOutsideTestSuitesStayPartAPILibrary;

use PHPUnit\Framework\TestCase;

abstract class KernelTestCase extends TestCase
{
  public function bootKernel(): void {}
}
