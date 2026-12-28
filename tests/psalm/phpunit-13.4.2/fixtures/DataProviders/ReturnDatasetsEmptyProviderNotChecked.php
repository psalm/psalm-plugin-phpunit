<?php

// The @return datasets of an empty provider are not checked

namespace DataProviders\ReturnDatasetsEmptyProviderNotChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{int, int}>
   * @psalm-pure
   */
  public static function pairs(): array {
    return [];
  }

  #[DataProvider('pairs', true, true)]
  public function testSkipped(int $value): void {
    $this->assertSame(1, $value);
  }

  // error: InvalidDataProvider "DataProviders\ReturnDatasetsEmptyProviderNotChecked\MyTestCase::pairs() provides no datasets for DataProviders\ReturnDatasetsEmptyProviderNotChecked\MyTestCase::testNotSkipped"
  #[DataProvider('pairs')]
  public function testNotSkipped(int $value): void {
    $this->assertSame(1, $value);
  }
}
