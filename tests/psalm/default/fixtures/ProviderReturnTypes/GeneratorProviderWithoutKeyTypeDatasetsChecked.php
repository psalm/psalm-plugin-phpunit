<?php

// A generator provider without a key type has its datasets checked

namespace ProviderReturnTypes\GeneratorProviderWithoutKeyTypeDatasetsChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /**
   * @return \Generator<array{int}>
   * @psalm-pure
   */
  public static function provide(): \Generator {
    yield [1];
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
