<?php

// Non-public external data provider is reported

namespace DataProviders\NonPublicExternalDataProviderReported;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  protected static function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  /**
   * @dataProvider External::provide */ // error: InvalidDataProvider "Data provider method DataProviders\NonPublicExternalDataProviderReported\External::provide must be public"
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
