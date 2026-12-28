<?php

// Invalid data provider can be suppressed on the test class

namespace DataProviders\InvalidDataProviderCanSuppressedTestClass;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/**
 * @psalm-suppress InvalidDataProvider
 */
final class MyTestCase extends TestCase
{
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public function provide() {
    yield [1];
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
