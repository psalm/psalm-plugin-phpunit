<?php

// An ignored #[TestWith] can be suppressed on the test method

namespace Datasets\IgnoredTestWithCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1]];
  }

  /**
   * @psalm-suppress IgnoredTestWith
   */
  #[DataProvider('provide')]
  #[TestWith([2])]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
