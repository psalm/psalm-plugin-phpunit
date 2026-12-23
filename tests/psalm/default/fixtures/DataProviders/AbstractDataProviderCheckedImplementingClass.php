<?php

// Abstract data provider is checked in the implementing class

namespace DataProviders\AbstractDataProviderCheckedImplementingClass;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  abstract protected static function provide();

  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  #[\Override]
  public static function provide() {
    yield [1];
  }
}
