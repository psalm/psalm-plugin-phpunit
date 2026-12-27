<?php

// An implementation inheriting a @return type without mixed is reported only for the contract

namespace DataProviders\ImplementationInheritingReturnTypeWithoutMixedReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return list<array{string}>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  // error: InvalidArgument "Argument 1 of DataProviders\ImplementationInheritingReturnTypeWithoutMixedReported\BaseTestCase::testAmount expects int, string provided by DataProviders\ImplementationInheritingReturnTypeWithoutMixedReported\BaseTestCase::amounts():(list<list{string}>)"
  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}
}

final class MyTestCase extends BaseTestCase {
  /** @psalm-pure */
  #[\Override]
  public static function amounts(): array {
    return [['100']];
  }
}

final class OtherTestCase extends BaseTestCase {
  /** @psalm-pure */
  #[\Override]
  public static function amounts(): array {
    return [['100']];
  }
}
