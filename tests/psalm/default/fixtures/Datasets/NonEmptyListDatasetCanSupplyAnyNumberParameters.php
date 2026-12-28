<?php

// A non-empty-list dataset can supply any number of parameters

namespace Datasets\NonEmptyListDatasetCanSupplyAnyNumberParameters;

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

  #[DataProvider('provide')]
  public function testSomething(string $a, string $b): void {
    $this->assertSame($a, $b);
  }
}
