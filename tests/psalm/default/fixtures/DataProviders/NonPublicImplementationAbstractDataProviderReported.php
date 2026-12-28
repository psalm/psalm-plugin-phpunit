<?php

// Non-public implementation of an abstract #[DataProvider] is reported

namespace DataProviders\NonPublicImplementationAbstractDataProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  abstract protected static function provide();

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
  // error: InvalidDataProvider "Data provider method DataProviders\NonPublicImplementationAbstractDataProviderReported\MyTestCase::provide must be public"
  protected static function provide() {
    yield [1];
  }
}
