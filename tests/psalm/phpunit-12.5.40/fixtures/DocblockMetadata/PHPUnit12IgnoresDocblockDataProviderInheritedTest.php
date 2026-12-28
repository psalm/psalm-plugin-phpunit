<?php

// PHPUnit 12 ignores a docblock data provider of an inherited test

namespace DocblockMetadata\PHPUnit12IgnoresDocblockDataProviderInheritedTest;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  abstract public function provide();

  /**
   * @dataProvider provide */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @dataProvider docblock tag, use #[DataProvider] or #[DataProviderExternal] instead"
  public function testSomething(): void {
    $this->assertTrue(true);
  }
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  #[\Override]
  public function provide() {
    yield [1];
  }
}
