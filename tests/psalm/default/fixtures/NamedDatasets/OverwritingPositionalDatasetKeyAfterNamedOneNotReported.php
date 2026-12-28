<?php

// Overwriting a positional dataset key after a named one is not reported

namespace NamedDatasets\OverwritingPositionalDatasetKeyAfterNamedOneNotReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [
      [0 => 1, 'b' => 'x', 0 => 2], // error: DuplicateArrayKey "Key '0' already exists on array"
      [1, 'b' => 'x', '0' => 2], // error: DuplicateArrayKey "Key '0' already exists on array"
      [1, 'b' => 'x', 0 => 2], // error: DuplicateArrayKey "Key '0' already exists on array"
    ];
  }

  #[DataProvider('provide')]
  public function testSomething(int $a, string $b): void {
    $this->assertNotEmpty($a . $b);
  }
}
