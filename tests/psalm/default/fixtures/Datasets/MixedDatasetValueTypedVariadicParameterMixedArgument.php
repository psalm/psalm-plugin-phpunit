<?php

// A mixed dataset value for a typed variadic parameter is a mixed argument

namespace Datasets\MixedDatasetValueTypedVariadicParameterMixedArgument;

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

  // error: MixedArgument "Argument 1 of Datasets\MixedDatasetValueTypedVariadicParameterMixedArgument\MyTestCase::testSomething cannot be mixed, expecting string provided by Datasets\MixedDatasetValueTypedVariadicParameterMixedArgument\MyTestCase::provide():(iterable[pure]<string, list{mixed}>)"
  #[DataProvider('provide')]
  public function testSomething(string ...$s): void {
    $this->assertNotEmpty($s);
  }
}
