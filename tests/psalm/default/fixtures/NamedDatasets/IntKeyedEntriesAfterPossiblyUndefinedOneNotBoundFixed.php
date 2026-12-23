<?php

// Int-keyed entries after a possibly undefined one are not bound to fixed parameters

namespace NamedDatasets\IntKeyedEntriesAfterPossiblyUndefinedOneNotBoundFixed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{tag: int, 0?: int, 1: int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1 => 2, 'tag' => 1]];
  }

  #[DataProvider('provide')]
  public function testSomething(int $a, int $b = 0, int $tag = 0): void {
    $this->assertNotEmpty($a . $b . $tag);
  }
}
