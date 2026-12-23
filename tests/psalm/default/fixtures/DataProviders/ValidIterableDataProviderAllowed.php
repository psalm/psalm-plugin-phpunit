<?php

// Valid iterable data provider is allowed

namespace DataProviders\ValidIterableDataProviderAllowed;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    yield [1];
  }

  /**
   * @dataProvider provide
   */
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
