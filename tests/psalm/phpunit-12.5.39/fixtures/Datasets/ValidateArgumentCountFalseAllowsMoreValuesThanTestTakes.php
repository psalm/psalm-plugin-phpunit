<?php

// validateArgumentCount: false allows more values than the test takes

namespace Datasets\ValidateArgumentCountFalseAllowsMoreValuesThanTestTakes;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int, int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1, 2]];
  }

  // error: TooManyArguments "Too many arguments for Datasets\ValidateArgumentCountFalseAllowsMoreValuesThanTestTakes\MyTestCase::testValidated - expecting 1 but saw 2 provided by Datasets\ValidateArgumentCountFalseAllowsMoreValuesThanTestTakes\MyTestCase::provide():(iterable<int, list{int, int}>)"
  #[DataProvider('provide', true)]
  public function testValidated(int $value): void {
    $this->assertSame(1, $value);
  }

  #[DataProvider('provide', false)]
  public function testNotValidated(int $value): void {
    $this->assertSame(1, $value);
  }
}
