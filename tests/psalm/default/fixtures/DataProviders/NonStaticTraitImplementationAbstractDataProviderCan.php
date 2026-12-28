<?php

// Non-static trait implementation of an abstract data provider can be suppressed on the test class

namespace DataProviders\NonStaticTraitImplementationAbstractDataProviderCan;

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

/** @psalm-pure */
trait Provides {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public function provide() {
    yield [1];
  }
}

/**
 * @psalm-suppress InvalidDataProvider
 */
final class MyTestCase extends BaseTestCase {
  use Provides;
}
