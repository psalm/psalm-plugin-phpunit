<?php

// An iterable provider without a key type has its datasets checked

namespace ProviderReturnTypes\IterableProviderWithoutKeyTypeDatasetsChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1];
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
