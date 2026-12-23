<?php

// An iterable provider without a key type and with non-array values is still reported

namespace ProviderReturnTypes\IterableProviderWithoutKeyTypeNonArrayValuesStill;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /**
   * @psalm-pure
   * @return iterable<int> */ // error: InvalidReturnType "Providers must return iterable<array-key, array<array-key, mixed>>, iterable[pure]<mixed, int> provided"
  public static function provide(): iterable {
    yield 1;
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
