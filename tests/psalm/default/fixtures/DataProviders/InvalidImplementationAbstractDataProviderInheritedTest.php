<?php

// Invalid implementation of an abstract data provider of an inherited #[Test] method is reported

namespace DataProviders\InvalidImplementationAbstractDataProviderInheritedTest;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  abstract public function provide();

  #[\PHPUnit\Framework\Attributes\Test]
  #[\PHPUnit\Framework\Attributes\DataProvider('provide')]
  public function check(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  #[\Override]
  // error: InvalidDataProvider "Data provider method DataProviders\InvalidImplementationAbstractDataProviderInheritedTest\MyTestCase::provide must be static"
  public function provide() {
    yield [1];
  }
}
