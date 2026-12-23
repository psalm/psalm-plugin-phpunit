<?php

// A new positional dataset key after an overwritten one is still reported

namespace NamedDatasets\NewPositionalDatasetKeyAfterOverwrittenOneStillReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0: int, 1: int, b: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    // error: InvalidNamedArgument "Cannot use positional argument after named argument in a dataset provided by NamedDatasets\NewPositionalDatasetKeyAfterOverwrittenOneStillReported\MyTestCase::provide()"
    // error: DuplicateArrayKey "Key '0' already exists on array"
    return [[0 => 1, 'b' => 'x', 0 => 2, 3]];
  }

  #[DataProvider('provide')]
  public function testSomething(int $a, int $c, string $b): void {
    $this->assertNotSame($a, $c);
  }
}
