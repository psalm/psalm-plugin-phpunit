<?php

// PHPUnit 12 reports a non-static implementation of an abstract #[DataProvider]

namespace DocblockMetadata\PHPUnit12ReportsNonStaticImplementationAbstract;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  abstract public function provide();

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
  // error: InvalidDataProvider "Data provider method DocblockMetadata\PHPUnit12ReportsNonStaticImplementationAbstract\MyTestCase::provide must be static"
  public function provide() {
    yield [1];
  }
}
