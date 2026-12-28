<?php

// An inherited test with another provider is not reported for one empty implementation

namespace DataProviders\InheritedTestAnotherProviderNotReportedOneEmpty;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return array<array<int>>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  public static function fixed(): array {
    return [[1]];
  }

  #[DataProvider('fixed')]
  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return array{}
   * @psalm-pure
   */
  #[\Override]
  public static function amounts(): array {
    return [];
  }
}
