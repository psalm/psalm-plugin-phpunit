<?php

// An issue of an inherited test can be suppressed on the overriding data provider

namespace DataProviders\IssueInheritedTestCanSuppressedOverridingDataProvider;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return array<array<int>>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return list<array{int, int}>
   * @psalm-pure
   * @psalm-suppress TooManyArguments
   */
  #[\Override]
  public static function amounts(): array {
    return [[100, 1]];
  }
}
