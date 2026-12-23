<?php

// A possibly undefined mixed dataset value for a required parameter is an invalid argument

namespace Datasets\PossiblyUndefinedMixedDatasetValueRequiredParameter;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{0: string, 1?: mixed}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => ['a'];
  }

  // error: InvalidArgument "Argument 2 of Datasets\PossiblyUndefinedMixedDatasetValueRequiredParameter\MyTestCase::testSomething is not optional, but possibly undefined mixed provided by Datasets\PossiblyUndefinedMixedDatasetValueRequiredParameter\MyTestCase::provide():(iterable[pure]<string, array{0: string, 1?: mixed}>)"
  #[DataProvider('provide')]
  public function testSomething(string $a, string $b): void {
    $this->assertNotSame($a, $b);
  }
}
