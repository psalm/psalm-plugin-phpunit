<?php

// #[DataProviderExternal] can be repeated and mixed with #[DataProvider]

namespace ExternalProviders\DataProviderExternalCanRepeatedMixedDataProvider;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function first() {
    yield [1];
  }

  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function second() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function own() {
    yield [1];
  }

  #[Attributes\DataProviderExternal(External::class, 'first')]
  #[Attributes\DataProvider('own')]
  #[Attributes\DataProviderExternal(External::class, 'second')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
