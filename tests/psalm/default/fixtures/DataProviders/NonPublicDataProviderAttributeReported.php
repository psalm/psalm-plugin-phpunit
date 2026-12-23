<?php

// Non-public #[DataProvider] is reported

namespace DataProviders\NonPublicDataProviderAttributeReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  private static function provide() {
    yield [1];
  }

  // error: InvalidDataProvider "Data provider method DataProviders\NonPublicDataProviderAttributeReported\MyTestCase::provide must be public"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
