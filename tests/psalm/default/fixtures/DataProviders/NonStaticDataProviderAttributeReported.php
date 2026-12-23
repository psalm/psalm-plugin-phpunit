<?php

// Non-static #[DataProvider] is reported

namespace DataProviders\NonStaticDataProviderAttributeReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public function provide() {
    yield [1];
  }

  // error: InvalidDataProvider "Data provider method DataProviders\NonStaticDataProviderAttributeReported\MyTestCase::provide must be static"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
