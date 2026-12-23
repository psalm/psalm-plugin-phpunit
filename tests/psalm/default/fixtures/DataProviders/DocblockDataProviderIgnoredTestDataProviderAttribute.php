<?php

// Docblock data provider is ignored when the test has a #[DataProvider] attribute

namespace DataProviders\DocblockDataProviderIgnoredTestDataProviderAttribute;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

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
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public function legacy() {
    yield [1];
  }

  /**
   * @dataProvider legacy
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
