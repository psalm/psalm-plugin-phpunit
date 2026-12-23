<?php

// A provider without a @return type whose datasets are not arrays is reported

namespace ProviderReturnTypes\ProviderWithoutReturnTypeWhoseDatasetsNotArraysReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  // error: InvalidReturnType "Providers must return iterable<array-key, array<array-key, mixed>>, Generator<int, 1, mixed, mixed> provided"
  public static function provide(): iterable {
    yield 1;
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
