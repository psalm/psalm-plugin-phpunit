<?php

// An overriding data provider of an inherited test is checked once, in the class declaring it

namespace DataProviders\OverridingDataProviderInheritedTestCheckedOnceClass;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return array<array<mixed>>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  // error: MixedArgument "Argument 1 of DataProviders\OverridingDataProviderInheritedTestCheckedOnceClass\BaseTestCase::testAmount cannot be mixed, expecting int provided by DataProviders\OverridingDataProviderInheritedTestCheckedOnceClass\BaseTestCase::amounts():(array<array-key, array<array-key, mixed>>)"
  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}
}

abstract class MiddleTestCase extends BaseTestCase {
  /**
   * @return list<array{string}>
   * @psalm-pure
   */
  #[\Override]
  // error: InvalidArgument "Argument 1 of DataProviders\OverridingDataProviderInheritedTestCheckedOnceClass\MiddleTestCase::testAmount expects int, string provided by DataProviders\OverridingDataProviderInheritedTestCheckedOnceClass\MiddleTestCase::amounts():(list<list{string}>)"
  public static function amounts(): array {
    return [['100']];
  }
}

final class MyTestCase extends MiddleTestCase {}

final class OtherTestCase extends MiddleTestCase {}
