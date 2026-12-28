<?php

// The first possibly undefined positional entry is checked against its own parameter

namespace NamedDatasets\FirstPossiblyUndefinedPositionalEntryCheckedAgainstOwn;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0?: int, tag: int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['tag' => 1]];
  }

  // error: InvalidArgument "Argument 1 of NamedDatasets\FirstPossiblyUndefinedPositionalEntryCheckedAgainstOwn\MyTestCase::testSomething is not optional, but possibly undefined int provided by NamedDatasets\FirstPossiblyUndefinedPositionalEntryCheckedAgainstOwn\MyTestCase::provide():(iterable<int, array{0?: int, tag: int}>)"
  #[DataProvider('provide')]
  public function testSomething(int $a, int $tag): void {
    $this->assertNotSame($a, $tag);
  }
}
