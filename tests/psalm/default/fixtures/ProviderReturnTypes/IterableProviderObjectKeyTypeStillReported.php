<?php

// An iterable provider with an object key type is still reported

namespace ProviderReturnTypes\IterableProviderObjectKeyTypeStillReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /**
   * @psalm-pure
   * @return iterable<object, array{int}> */ // error: InvalidReturnType "Providers must return iterable<array-key, array<array-key, mixed>>, iterable[pure]<object, list{int}> provided"
  public static function provide(): iterable {
    yield new \stdClass => [1];
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
