<?php

namespace DataProviders\InvalidImplementationAbstractDataProviderInheritedTestMethod;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  abstract public function provide();

  #[Test]
  #[DataProvider('provide')]
  public function check(int $int): void {
    $this->assertSame(1, $int);
  }
}
