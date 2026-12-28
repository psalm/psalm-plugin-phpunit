<?php

// Datasets with more values than the test takes are reported on PHPUnit 12.2

namespace Datasets\DatasetsMoreValuesThanTestTakesReportedPHPUnit122;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\TestWith;

final class Datasets {
  /**
   * @return iterable<int, array{int, int}>
   * @psalm-pure
   */
  public static function pairs(): iterable {
    return [[1, 2]];
  }
}

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int, int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1, 2]];
  }

  // error: TooManyArguments "Too many arguments for Datasets\DatasetsMoreValuesThanTestTakesReportedPHPUnit122\MyTestCase::testProvided - expecting 1 but saw 2 provided by Datasets\DatasetsMoreValuesThanTestTakesReportedPHPUnit122\MyTestCase::provide():(iterable<int, list{int, int}>)"
  #[DataProvider('provide')]
  public function testProvided(int $value): void {
    $this->assertSame(1, $value);
  }

  // error: TooManyArguments "Too many arguments for Datasets\DatasetsMoreValuesThanTestTakesReportedPHPUnit122\MyTestCase::testExternal - expecting 1 but saw 2 provided by Datasets\DatasetsMoreValuesThanTestTakesReportedPHPUnit122\Datasets::pairs():(iterable<int, list{int, int}>)"
  #[DataProviderExternal(Datasets::class, 'pairs')]
  public function testExternal(int $value): void {
    $this->assertSame(1, $value);
  }

  // error: TooManyArguments "Too many arguments for Datasets\DatasetsMoreValuesThanTestTakesReportedPHPUnit122\MyTestCase::testInline - expecting 1 but saw 2 provided by #[TestWith]:(list{list{1, 2}})"
  #[TestWith([1, 2])]
  public function testInline(int $value): void {
    $this->assertSame(1, $value);
  }
}
