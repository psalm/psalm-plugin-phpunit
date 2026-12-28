<?php

// Invalid implementation of an abstract data provider can be suppressed on the provider

namespace DataProviders\InvalidImplementationAbstractDataProviderCanSuppressed;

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
   * @psalm-suppress InvalidDataProvider
   */
  #[\Override]
  public function provide() {
    yield [1];
  }
}
