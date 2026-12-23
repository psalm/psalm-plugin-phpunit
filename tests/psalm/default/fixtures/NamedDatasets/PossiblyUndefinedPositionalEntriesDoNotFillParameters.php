<?php

// Possibly undefined positional entries do not fill parameters

namespace NamedDatasets\PossiblyUndefinedPositionalEntriesDoNotFillParameters;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0?: int, a: int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['a' => 1]];
  }

  #[DataProvider('provide')]
  public function testSomething(int $a = 0): void {
    $this->assertNotEmpty($a);
  }
}
