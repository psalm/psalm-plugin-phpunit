<?php

// Valid iterable #[DataProvider] is allowed

namespace DataProviders\ValidIterableDataProviderAttributeAllowed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    yield [1];
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
