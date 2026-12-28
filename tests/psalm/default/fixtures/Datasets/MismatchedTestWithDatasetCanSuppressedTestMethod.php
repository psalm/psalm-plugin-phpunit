<?php

// A mismatched #[TestWith] dataset can be suppressed on the test method

namespace Datasets\MismatchedTestWithDatasetCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class MyTestCase extends TestCase {
  /**
   * @psalm-suppress InvalidArgument
   */
  #[TestWith(['not an int'])]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
