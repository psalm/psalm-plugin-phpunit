<?php

// Underspecified array data provider is reported

namespace ProviderReturnTypes\UnderspecifiedArrayDataProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @psalm-pure
   * @return array */ // error: MixedReturnStatement "Providers must return iterable<array-key, array<array-key, mixed>>, possibly different array<array-key, mixed> provided"
  public static function provide() {
    return [1 => [1]];
  }
  /**
   * @return void
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
