<?php

// Non-public @dataProvider is reported

namespace DataProviders\NonPublicDataProviderReported;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  protected static function provide() {
    yield [1];
  }

  /**
   * @dataProvider provide */ // error: InvalidDataProvider "Data provider method DataProviders\NonPublicDataProviderReported\MyTestCase::provide must be public"
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
