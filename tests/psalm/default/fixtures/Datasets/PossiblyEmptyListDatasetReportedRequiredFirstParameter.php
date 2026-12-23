<?php

// A possibly empty list dataset is reported for a required first parameter only

namespace Datasets\PossiblyEmptyListDatasetReportedRequiredFirstParameter;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list<string>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => ['a', 'b'];
  }

  // error: InvalidArgument "Argument 1 of Datasets\PossiblyEmptyListDatasetReportedRequiredFirstParameter\MyTestCase::testSomething is not optional, but possibly undefined string provided by Datasets\PossiblyEmptyListDatasetReportedRequiredFirstParameter\MyTestCase::provide():(iterable[pure]<string, list<string>>)"
  #[DataProvider('provide')]
  public function testSomething(string $a, string $b): void {
    $this->assertSame($a, $b);
  }
}
