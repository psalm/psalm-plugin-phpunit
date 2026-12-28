<?php

// Unsealed datasets whose values cannot fill a missing parameter are reported

namespace NamedDatasets\UnsealedDatasetsWhoseValuesCannotFillMissingParameter;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{a: int, ...<string, int>}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['a' => 1, 'x' => 2]];
  }

  // error: TooFewArguments "Too few arguments for NamedDatasets\UnsealedDatasetsWhoseValuesCannotFillMissingParameter\MyTestCase::testSomething - parameter $b is not provided by NamedDatasets\UnsealedDatasetsWhoseValuesCannotFillMissingParameter\MyTestCase::provide():(iterable<int, array{a: int, ...<string, int>}>)"
  #[DataProvider('provide')]
  public function testSomething(int $a, array $b): void {
    // error: UnspecificEmptyAssertion "Use assertNotSame(0, ...) instead of assertNotEmpty()"
    $this->assertNotEmpty($a);
    $this->assertNotEmpty($b);
  }
}
