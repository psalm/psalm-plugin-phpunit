<?php

// The value of a dependency is passed to an inherited test with an implemented data provider

namespace DataProviders\ValueDependencyPassedInheritedTestImplementedData;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

abstract class BaseTestCase extends TestCase {
  /**
   * @return array<array<int>>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  public function testCurrency(): string {
    return 'EUR';
  }

  #[Depends('testCurrency')]
  #[DataProvider('amounts')]
  public function testAmount(int $cents, string $currency): void {}
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  #[\Override]
  public static function amounts(): array {
    return [[100]];
  }
}
