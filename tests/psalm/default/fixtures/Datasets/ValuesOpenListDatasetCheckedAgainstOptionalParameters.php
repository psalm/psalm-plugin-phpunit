<?php

// The values of an open list dataset are checked against optional parameters

namespace Datasets\ValuesOpenListDatasetCheckedAgainstOptionalParameters;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, non-empty-list<string>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => ['a', 'b'];
  }

  // error: InvalidArgument "Argument 2 of Datasets\ValuesOpenListDatasetCheckedAgainstOptionalParameters\MyTestCase::testSomething expects int, string provided by Datasets\ValuesOpenListDatasetCheckedAgainstOptionalParameters\MyTestCase::provide():(iterable[pure]<string, non-empty-list<string>>)"
  #[DataProvider('provide')]
  public function testSomething(string $a, int $b = 1): void {
    $this->assertSame($a, (string) $b);
  }
}
