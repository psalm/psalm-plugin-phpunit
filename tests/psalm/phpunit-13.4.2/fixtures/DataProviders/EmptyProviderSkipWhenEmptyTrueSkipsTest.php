<?php

// An empty provider with skipWhenEmpty: true skips the test

namespace DataProviders\EmptyProviderSkipWhenEmptyTrueSkipsTest;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return array{}
   * @psalm-pure
   */
  public static function none(): array {
    return [];
  }

  #[DataProvider('none', true, true)]
  public function testSkipped(int $value): void {
    $this->assertSame(1, $value);
  }

  // error: InvalidDataProvider "DataProviders\EmptyProviderSkipWhenEmptyTrueSkipsTest\MyTestCase::none() provides no datasets for DataProviders\EmptyProviderSkipWhenEmptyTrueSkipsTest\MyTestCase::testNotSkipped"
  #[DataProvider('none', true, false)]
  public function testNotSkipped(int $value): void {
    $this->assertSame(1, $value);
  }
}
