<?php

// The body of an implementation inheriting a mixed @return type is checked for the inherited test

namespace DataProviders\BodyImplementationInheritingMixedReturnTypeChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return array<array<mixed>>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  // error: MixedArgument "Argument 1 of DataProviders\BodyImplementationInheritingMixedReturnTypeChecked\BaseTestCase::testAmount cannot be mixed, expecting int provided by DataProviders\BodyImplementationInheritingMixedReturnTypeChecked\BaseTestCase::amounts():(array<array-key, array<array-key, mixed>>)"
  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}
}

final class MyTestCase extends BaseTestCase {
  /** @psalm-pure */
  #[\Override]
  // error: InvalidArgument "Argument 1 of DataProviders\BodyImplementationInheritingMixedReturnTypeChecked\MyTestCase::testAmount expects int, '100' provided by DataProviders\BodyImplementationInheritingMixedReturnTypeChecked\MyTestCase::amounts():(array{0: list{'100'}})"
  public static function amounts(): array {
    return [['100']];
  }
}
