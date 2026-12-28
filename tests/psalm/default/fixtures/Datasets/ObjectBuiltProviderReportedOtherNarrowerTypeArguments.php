<?php

// An object built by the provider is reported for other or narrower type arguments of a test parameter

namespace Datasets\ObjectBuiltProviderReportedOtherNarrowerTypeArguments;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{\ArrayIterator<int, string>, \ArrayIterator<array-key, int>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[new \ArrayIterator(['a']), new \ArrayIterator([1])]];
  }

  /**
   * @param \ArrayIterator<array-key, int> $other
   * @param \ArrayIterator<int, int> $narrower
   */
  // error: InvalidArgument "Argument 1 of Datasets\ObjectBuiltProviderReportedOtherNarrowerTypeArguments\MyTestCase::testSomething expects ArrayIterator<array-key, int>, ArrayIterator<int, string> provided by Datasets\ObjectBuiltProviderReportedOtherNarrowerTypeArguments\MyTestCase::provide():(list<list{ArrayIterator<int, string>, ArrayIterator<array-key, int>}>)"
  // error: MixedArgumentTypeCoercion "Argument 2 of Datasets\ObjectBuiltProviderReportedOtherNarrowerTypeArguments\MyTestCase::testSomething expects ArrayIterator<int, int>, but parent type ArrayIterator<array-key, int> provided by Datasets\ObjectBuiltProviderReportedOtherNarrowerTypeArguments\MyTestCase::provide():(list<list{ArrayIterator<int, string>, ArrayIterator<array-key, int>}>)"
  #[DataProvider('provide')]
  public function testSomething(\ArrayIterator $other, \ArrayIterator $narrower): void {}
}
