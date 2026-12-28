<?php

// A mixed value of a positional list dataset is a mixed argument

namespace Datasets\MixedValuePositionalListDatasetMixedArgument;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{mixed}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => ['a'];
  }

  // error: MixedArgument "Argument 1 of Datasets\MixedValuePositionalListDatasetMixedArgument\MyTestCase::testSomething cannot be mixed, expecting string provided by Datasets\MixedValuePositionalListDatasetMixedArgument\MyTestCase::provide():(iterable[pure]<string, list{mixed}>)"
  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertSame('a', $s);
  }
}
