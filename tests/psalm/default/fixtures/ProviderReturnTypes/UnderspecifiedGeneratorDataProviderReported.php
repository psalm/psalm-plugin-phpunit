<?php

// Underspecified generator data provider is reported

namespace ProviderReturnTypes\UnderspecifiedGeneratorDataProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @psalm-pure
   * @return \Generator */ // error: MixedReturnStatement "Providers must return iterable<array-key, array<array-key, mixed>>, possibly different Generator[pure]<mixed, mixed, mixed, mixed> provided"
  public static function provide() {
    yield 1 => [1];
  }
  /**
   * @return void
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
