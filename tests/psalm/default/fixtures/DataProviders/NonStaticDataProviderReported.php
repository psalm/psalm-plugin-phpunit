<?php

// Non-static @dataProvider is reported

namespace DataProviders\NonStaticDataProviderReported;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public function provide() {
    yield [1];
  }

  /**
   * @dataProvider provide */ // error: InvalidDataProvider "Data provider method DataProviders\NonStaticDataProviderReported\MyTestCase::provide must be static"
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
