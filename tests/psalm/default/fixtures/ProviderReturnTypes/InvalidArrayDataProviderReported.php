<?php

// Invalid array data provider is reported

namespace ProviderReturnTypes\InvalidArrayDataProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @psalm-pure
   * @return array<int,int> */ // error: InvalidReturnType "Providers must return iterable<array-key, array<array-key, mixed>>, array<int, int> provided"
  public static function provide() {
    return [1 => 1];
  }
  /**
   * @return void
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
