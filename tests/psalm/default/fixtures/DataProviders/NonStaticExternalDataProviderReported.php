<?php

// Non-static external data provider is reported

namespace DataProviders\NonStaticExternalDataProviderReported;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  /**
   * @dataProvider External::provide */ // error: InvalidDataProvider "Data provider method DataProviders\NonStaticExternalDataProviderReported\External::provide must be static"
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
