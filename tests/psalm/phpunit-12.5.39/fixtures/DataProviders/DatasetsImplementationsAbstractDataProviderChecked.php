<?php

// Datasets of implementations of an abstract data provider are checked for the inherited test

namespace DataProviders\DatasetsImplementationsAbstractDataProviderChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return array<array<mixed>>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  // error: MixedArgument "Argument 1 of DataProviders\DatasetsImplementationsAbstractDataProviderChecked\BaseTestCase::testAmount cannot be mixed, expecting int provided by DataProviders\DatasetsImplementationsAbstractDataProviderChecked\BaseTestCase::amounts():(array<array-key, array<array-key, mixed>>)"
  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}
}

final class WrongTestCase extends BaseTestCase {
  /**
   * @return list<array{string}>
   * @psalm-pure
   */
  #[\Override]
  // error: InvalidArgument "Argument 1 of DataProviders\DatasetsImplementationsAbstractDataProviderChecked\WrongTestCase::testAmount expects int, string provided by DataProviders\DatasetsImplementationsAbstractDataProviderChecked\WrongTestCase::amounts():(list<list{string}>)"
  public static function amounts(): array {
    return [['100']];
  }
}

final class SurplusTestCase extends BaseTestCase {
  /**
   * @return list<array{int, int}>
   * @psalm-pure
   */
  #[\Override]
  // error: TooManyArguments "Too many arguments for DataProviders\DatasetsImplementationsAbstractDataProviderChecked\SurplusTestCase::testAmount - expecting 1 but saw 2 provided by DataProviders\DatasetsImplementationsAbstractDataProviderChecked\SurplusTestCase::amounts():(list<list{int, int}>)"
  public static function amounts(): array {
    return [[100, 1]];
  }
}

final class MissingTestCase extends BaseTestCase {
  /**
   * @return list<array{}>
   * @psalm-pure
   */
  #[\Override]
  // error: TooFewArguments "Too few arguments for DataProviders\DatasetsImplementationsAbstractDataProviderChecked\MissingTestCase::testAmount - expecting at least 1, but saw 0 provided by DataProviders\DatasetsImplementationsAbstractDataProviderChecked\MissingTestCase::amounts():(list<array<never, never>>)"
  public static function amounts(): array {
    return [[]];
  }
}

final class EmptyTestCase extends BaseTestCase {
  /**
   * @return array{}
   * @psalm-pure
   */
  #[\Override]
  // error: InvalidDataProvider "DataProviders\DatasetsImplementationsAbstractDataProviderChecked\EmptyTestCase::amounts() provides no datasets for DataProviders\DatasetsImplementationsAbstractDataProviderChecked\EmptyTestCase::testAmount"
  public static function amounts(): array {
    return [];
  }
}
