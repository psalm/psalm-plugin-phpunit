<?php

// Invalid data provider can be suppressed on the test method

namespace DataProviders\InvalidDataProviderCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public function provide() {
    yield [1];
  }

  /**
   * @psalm-suppress InvalidDataProvider
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
