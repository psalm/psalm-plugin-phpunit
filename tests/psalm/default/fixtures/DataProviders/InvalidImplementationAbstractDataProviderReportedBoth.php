<?php

// Invalid implementation of an abstract data provider is reported for both the inherited and the own test

namespace DataProviders\InvalidImplementationAbstractDataProviderReportedBoth;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  abstract public function provide();

  #[Attributes\DataProvider('provide')]
  public function testInherited(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  #[\Override]
  // error: InvalidDataProvider "Data provider method DataProviders\InvalidImplementationAbstractDataProviderReportedBoth\MyTestCase::provide must be static"
  public function provide() {
    yield [1];
  }

  // error: InvalidDataProvider "Data provider method DataProviders\InvalidImplementationAbstractDataProviderReportedBoth\MyTestCase::provide must be static"
  #[Attributes\DataProvider('provide')]
  public function testOwn(int $int): void {
    $this->assertSame(1, $int);
  }
}
