<?php

// Docblock data provider is unused when the test has a #[DataProviderExternal] attribute

namespace ExternalProviders\DocblockDataProviderUnusedTestDataProviderExternal;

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

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  // error: PossiblyUnusedMethod "Cannot find any calls to method ExternalProviders\DocblockDataProviderUnusedTestDataProviderExternal\MyTestCase::legacy"
  public static function legacy() {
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
