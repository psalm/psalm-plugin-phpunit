<?php

// The values of an open list dataset are checked against the parameters they can fill

namespace Datasets\ValuesOpenListDatasetCheckedAgainstParametersTheyCan;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, non-empty-list<int>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => [1, 2];
  }

  // error: InvalidArgument "Argument 1 of Datasets\ValuesOpenListDatasetCheckedAgainstParametersTheyCan\MyTestCase::testSomething expects string, int provided by Datasets\ValuesOpenListDatasetCheckedAgainstParametersTheyCan\MyTestCase::provide():(iterable[pure]<string, non-empty-list<int>>)"
  // error: InvalidArgument "Argument 2 of Datasets\ValuesOpenListDatasetCheckedAgainstParametersTheyCan\MyTestCase::testSomething expects string, int provided by Datasets\ValuesOpenListDatasetCheckedAgainstParametersTheyCan\MyTestCase::provide():(iterable[pure]<string, non-empty-list<int>>)"
  #[DataProvider('provide')]
  public function testSomething(string $a, string $b): void {
    $this->assertSame($a, $b);
  }
}
