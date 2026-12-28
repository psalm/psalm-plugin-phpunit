<?php

// Underspecified iterable data provider is reported

namespace ProviderReturnTypes\UnderspecifiedIterableDataProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @psalm-pure
   * @return iterable */ // error: MixedReturnStatement "Providers must return iterable<array-key, array<array-key, mixed>>, possibly different iterable<mixed, mixed> provided"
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
