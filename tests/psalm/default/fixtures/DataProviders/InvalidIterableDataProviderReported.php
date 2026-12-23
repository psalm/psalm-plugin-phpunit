<?php

// Invalid iterable data provider is reported

namespace DataProviders\InvalidIterableDataProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @psalm-pure
   * @return iterable<int,int> */ // error: InvalidReturnType "Providers must return iterable<array-key, array<array-key, mixed>>, iterable[pure]<int, int> provided"
  public static function provide() {
    yield 1;
  }
  /**
   * @return void
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
