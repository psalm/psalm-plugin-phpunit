<?php

// Unsealed datasets whose extra keys cannot name a missing parameter are reported

namespace NamedDatasets\UnsealedDatasetsWhoseExtraKeysCannotNameMissing;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{a: int, ...<'other', int>}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['a' => 1, 'other' => 2]];
  }

  // error: TooFewArguments "Too few arguments for NamedDatasets\UnsealedDatasetsWhoseExtraKeysCannotNameMissing\MyTestCase::testSomething - parameter $b is not provided by NamedDatasets\UnsealedDatasetsWhoseExtraKeysCannotNameMissing\MyTestCase::provide():(iterable<int, array{a: int, ...<'other', int>}>)"
  #[DataProvider('provide')]
  public function testSomething(int $a, int $b): void {
    $this->assertNotSame($a, $b);
  }
}
