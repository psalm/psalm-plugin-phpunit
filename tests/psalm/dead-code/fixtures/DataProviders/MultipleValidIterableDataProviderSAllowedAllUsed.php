<?php

// Multiple valid iterable #[DataProvider]s are allowed, and all are used

namespace DataProviders\MultipleValidIterableDataProviderSAllowedAllUsed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provider1() {
    yield [1];
  }

  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provider2() {
    yield [1];
  }

  #[Attributes\DataProvider('provider1')]
  #[Attributes\DataProvider('provider2')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
