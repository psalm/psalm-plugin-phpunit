<?php

// A possibly false provider value is still reported when the rest is an argument type coercion

namespace Datasets\PossiblyFalseProviderValueStillReportedRestArgumentType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{array<int, int>|false}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => [[]];
  }

  /** @param list<int> $a */
  // error: ArgumentTypeCoercion "Argument 1 of Datasets\PossiblyFalseProviderValueStillReportedRestArgumentType\MyTestCase::testSomething expects list<int>, but parent type array<int, int>|false provided by Datasets\PossiblyFalseProviderValueStillReportedRestArgumentType\MyTestCase::provide():(iterable[pure]<string, list{array<int, int>|false}>)"
  // error: PossiblyFalseArgument "Argument 1 of Datasets\PossiblyFalseProviderValueStillReportedRestArgumentType\MyTestCase::testSomething cannot be false, possibly list<int> value expected by Datasets\PossiblyFalseProviderValueStillReportedRestArgumentType\MyTestCase::provide():(iterable[pure]<string, list{array<int, int>|false}>)"
  #[DataProvider('provide')]
  public function testSomething(array $a): void {
    $this->assertCount(0, $a);
  }
}
