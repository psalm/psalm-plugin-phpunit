<?php

// Invalid implementation of an abstract data provider is reported once for a deeper subclass

namespace DataProviders\InvalidImplementationAbstractDataProviderReportedOnce;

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

abstract class MiddleTestCase extends BaseTestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  #[\Override]
  // error: InvalidDataProvider "Data provider method DataProviders\InvalidImplementationAbstractDataProviderReportedOnce\MiddleTestCase::provide must be static"
  public function provide() {
    yield [1];
  }
}

final class MyTestCase extends MiddleTestCase {}

final class OtherTestCase extends MiddleTestCase {}
