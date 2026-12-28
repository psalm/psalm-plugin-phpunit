<?php

namespace DataProviders\PsalterMakesDataProvidersPublicStatic;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class Order {
  public function total(): int {
    return 1;
  }
}

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function instance(): iterable {
    yield [1];
  }

  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  #[\Deprecated('a private function')]
  public static function privateInstance(): iterable {
    yield [self::one()];
  }

  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  final public static function protectedStatic(): iterable {
    yield [1];
  }

  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  static function noVisibility(): iterable {
    yield [count([Order::class, 'total'])];
  }

  /** @psalm-pure */
  private static function one(): int {
    return 1;
  }

  #[DataProvider('instance')]
  #[DataProvider('privateInstance')]
  #[DataProvider('protectedStatic')]
  #[DataProvider('noVisibility')]
  public function testFirst(int $int): void {
    $this->assertGreaterThan(0, $int);
  }

  #[DataProvider('instance')]
  #[DataProvider('privateInstance')]
  public function testSecond(int $int): void {
    $this->assertSame(1, $int);
  }
}
