<?php

// Static implementation of an abstract data provider is not reported

namespace DataProviders\StaticImplementationAbstractDataProviderNotReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  abstract public static function provide();

  #[\PHPUnit\Framework\Attributes\DataProvider('provide')]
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
