<?php

// Invalid generator data provider is reported

namespace ProviderReturnTypes\InvalidGeneratorDataProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @psalm-pure
   * @return \Generator<int,int,mixed,void> */ // error: InvalidReturnType "Providers must return iterable<array-key, array<array-key, mixed>>, Generator[pure]<int, int, mixed, void> provided"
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
