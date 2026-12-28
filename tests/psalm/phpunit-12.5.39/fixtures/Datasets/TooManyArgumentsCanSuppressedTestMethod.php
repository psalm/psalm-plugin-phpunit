<?php

// TooManyArguments can be suppressed on the test method

namespace Datasets\TooManyArgumentsCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class MyTestCase extends TestCase {
  /**
   * @psalm-suppress TooManyArguments
   */
  #[TestWith([1, 2])]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
