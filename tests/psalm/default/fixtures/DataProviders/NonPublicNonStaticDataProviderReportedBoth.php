<?php

// Non-public non-static data provider is reported for both

namespace DataProviders\NonPublicNonStaticDataProviderReportedBoth;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  protected function provide() {
    yield [1];
  }

  // error: InvalidDataProvider "Data provider method DataProviders\NonPublicNonStaticDataProviderReportedBoth\MyTestCase::provide must be public"
  // error: InvalidDataProvider "Data provider method DataProviders\NonPublicNonStaticDataProviderReportedBoth\MyTestCase::provide must be static"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
