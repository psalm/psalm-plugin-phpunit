<?php

// Docblock data provider is ignored when the test has another PHPUnit attribute

namespace DataProviders\DocblockDataProviderIgnoredTestAnotherPHPUnitAttribute;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase
{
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
  #[Attributes\DataProviderExternal(External::class, 'provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
