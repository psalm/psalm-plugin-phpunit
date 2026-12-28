<?php

// An iterable provider without a @return type has its datasets checked against the yielded type

namespace ProviderReturnTypes\IterableProviderWithoutReturnTypeDatasetsCheckedAgainst;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  public static function provide(): iterable {
    yield 'one' => [1];
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
