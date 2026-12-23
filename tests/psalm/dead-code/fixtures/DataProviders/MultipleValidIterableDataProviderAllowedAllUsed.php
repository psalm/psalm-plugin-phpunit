<?php

// Multiple valid iterable @dataProvider are allowed, and all are used

namespace DataProviders\MultipleValidIterableDataProviderAllowedAllUsed;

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

  /**
   * @dataProvider provider1
   * @dataProvider provider2
   */
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
