<?php

// A mixed value of a string-keyed dataset is a mixed argument

namespace Datasets\MixedValueStringKeyedDatasetMixedArgument;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{s: mixed}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => ['s' => 'a'];
  }

  // error: MixedArgument "Argument 1 ($s) of Datasets\MixedValueStringKeyedDatasetMixedArgument\MyTestCase::testSomething cannot be mixed, expecting string provided by Datasets\MixedValueStringKeyedDatasetMixedArgument\MyTestCase::provide():(iterable[pure]<string, array{s: mixed}>)"
  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertSame('a', $s);
  }
}
