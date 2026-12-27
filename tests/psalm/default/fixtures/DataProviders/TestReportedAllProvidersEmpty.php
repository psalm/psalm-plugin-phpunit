<?php

// A test is reported when all of its providers are empty

namespace DataProviders\TestReportedAllProvidersEmpty;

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

  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  public static function some(): array {
    return [[1]];
  }

  /** @psalm-pure */
  public static function alsoNone(): array {
    return [];
  }

  // error: InvalidDataProvider "DataProviders\TestReportedAllProvidersEmpty\MyTestCase::none() provides no datasets for DataProviders\TestReportedAllProvidersEmpty\MyTestCase::testNone"
  #[DataProvider('none')]
  #[DataProvider('alsoNone')]
  public function testNone(int $value): void {
    $this->assertSame(1, $value);
  }

  #[DataProvider('none')]
  #[DataProvider('some')]
  public function testSome(int $value): void {
    $this->assertSame(1, $value);
  }

  #[DataProvider('none')]
  #[DataProvider(self::class)]
  public function testUnreadable(int $value): void {
    $this->assertSame(1, $value);
  }
}
