<?php

// Possibly undefined named dataset keys are reported once

namespace NamedDatasets\PossiblyUndefinedNamedDatasetKeysReportedOnce;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{a?: int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[]];
  }

  // error: InvalidArgument "Argument 1 ($a) of NamedDatasets\PossiblyUndefinedNamedDatasetKeysReportedOnce\MyTestCase::testSomething is not optional, but possibly undefined int provided by NamedDatasets\PossiblyUndefinedNamedDatasetKeysReportedOnce\MyTestCase::provide():(iterable<int, array{a?: int}>)"
  #[DataProvider('provide')]
  public function testSomething(int $a): void {
    // error: UnspecificEmptyAssertion "Use assertNotSame(0, ...) instead of assertNotEmpty()"
    $this->assertNotEmpty($a);
  }
}
