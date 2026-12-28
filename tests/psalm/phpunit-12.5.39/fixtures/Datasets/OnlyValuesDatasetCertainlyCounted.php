<?php

// Only the values a dataset certainly has are counted

namespace Datasets\OnlyValuesDatasetCertainlyCounted;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0: int, 1?: int}|array{int}>
   * @psalm-pure
   */
  public static function optional(): iterable {
    return [[1]];
  }

  /**
   * @return iterable<int, array{int, int}|array{int, int, int}>
   * @psalm-pure
   */
  public static function union(): iterable {
    return [[1, 2]];
  }

  #[DataProvider('optional')]
  public function testOptional(int $value): void {
    $this->assertSame(1, $value);
  }

  // error: TooManyArguments "Too many arguments for Datasets\OnlyValuesDatasetCertainlyCounted\MyTestCase::testUnion - expecting 1 but saw 2 provided by Datasets\OnlyValuesDatasetCertainlyCounted\MyTestCase::union():(iterable<int, list{0: int, 1: int, 2?: int}>)"
  #[DataProvider('union')]
  public function testUnion(int $value): void {
    $this->assertSame(1, $value);
  }
}
