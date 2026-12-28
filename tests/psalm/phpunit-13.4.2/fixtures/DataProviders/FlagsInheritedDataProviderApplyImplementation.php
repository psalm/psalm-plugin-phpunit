<?php

// The flags of an inherited #[DataProvider] apply to the implementation

namespace DataProviders\FlagsInheritedDataProviderApplyImplementation;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return array<array<int>>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  /**
   * @return array<array<int>>
   * @psalm-pure
   */
  abstract public static function none(): array;

  #[DataProvider('amounts', false)]
  public function testUnvalidated(int $cents): void {}

  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}

  #[DataProvider('none', true, true)]
  public function testSkipped(int $cents): void {}

  #[DataProvider('none')]
  public function testNone(int $cents): void {}
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return list<array{int, int}>
   * @psalm-pure
   */
  #[\Override]
  // error: TooManyArguments "Too many arguments for DataProviders\FlagsInheritedDataProviderApplyImplementation\MyTestCase::testAmount - expecting 1 but saw 2 provided by DataProviders\FlagsInheritedDataProviderApplyImplementation\MyTestCase::amounts():(list<list{int, int}>)"
  public static function amounts(): array {
    return [[100, 1]];
  }

  /**
   * @return array{}
   * @psalm-pure
   */
  #[\Override]
  // error: InvalidDataProvider "DataProviders\FlagsInheritedDataProviderApplyImplementation\MyTestCase::none() provides no datasets for DataProviders\FlagsInheritedDataProviderApplyImplementation\MyTestCase::testNone"
  public static function none(): array {
    return [];
  }
}
