<?php

// A possibly null provider value is still reported when the rest is an argument type coercion

namespace Datasets\PossiblyNullProviderValueStillReportedRestArgumentType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{array<int, int>|null}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => [[]];
  }

  /** @param list<int> $a */
  // error: ArgumentTypeCoercion "Argument 1 of Datasets\PossiblyNullProviderValueStillReportedRestArgumentType\MyTestCase::testSomething expects list<int>, but parent type array<int, int>|null provided by Datasets\PossiblyNullProviderValueStillReportedRestArgumentType\MyTestCase::provide():(iterable[pure]<string, list{array<int, int>|null}>)"
  // error: PossiblyNullArgument "Argument 1 of Datasets\PossiblyNullProviderValueStillReportedRestArgumentType\MyTestCase::testSomething cannot be null, possibly null value provided by Datasets\PossiblyNullProviderValueStillReportedRestArgumentType\MyTestCase::provide():(iterable[pure]<string, list{array<int, int>|null}>)"
  #[DataProvider('provide')]
  public function testSomething(array $a): void {
    $this->assertCount(0, $a);
  }
}
