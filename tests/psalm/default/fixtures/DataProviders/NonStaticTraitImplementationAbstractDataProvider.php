<?php

// Non-static trait implementation of an abstract data provider is reported

namespace DataProviders\NonStaticTraitImplementationAbstractDataProvider;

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
  // error: InvalidDataProvider "Data provider method DataProviders\NonStaticTraitImplementationAbstractDataProvider\MyTestCase::provide must be static"
  public function provide() {
    yield [1];
  }
}

final class MyTestCase extends BaseTestCase {
  use Provides;
}
