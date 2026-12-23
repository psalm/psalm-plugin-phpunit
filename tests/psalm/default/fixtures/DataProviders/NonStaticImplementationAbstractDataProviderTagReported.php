<?php

// Non-static implementation of an abstract @dataProvider is reported

namespace DataProviders\NonStaticImplementationAbstractDataProviderTagReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  abstract public function provide();

  /**
   * @dataProvider provide
   */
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
  // error: InvalidDataProvider "Data provider method DataProviders\NonStaticImplementationAbstractDataProviderTagReported\MyTestCase::provide must be static"
  public function provide() {
    yield [1];
  }
}
