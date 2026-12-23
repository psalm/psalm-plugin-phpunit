<?php

// A possibly false mixed array value is still a mixed argument type coercion

namespace Datasets\PossiblyFalseMixedArrayValueStillMixedArgumentType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{array<string, mixed>|false}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => [[]];
  }

  /** @param array<string, string> $a */
  // error: MixedArgumentTypeCoercion "Argument 1 of Datasets\PossiblyFalseMixedArrayValueStillMixedArgumentType\MyTestCase::testSomething expects array<string, string>, but parent type array<string, mixed>|false provided by Datasets\PossiblyFalseMixedArrayValueStillMixedArgumentType\MyTestCase::provide():(iterable[pure]<string, list{array<string, mixed>|false}>)"
  // error: PossiblyFalseArgument "Argument 1 of Datasets\PossiblyFalseMixedArrayValueStillMixedArgumentType\MyTestCase::testSomething cannot be false, possibly array<string, string> value expected by Datasets\PossiblyFalseMixedArrayValueStillMixedArgumentType\MyTestCase::provide():(iterable[pure]<string, list{array<string, mixed>|false}>)"
  #[DataProvider('provide')]
  public function testSomething(array $a): void {
    $this->assertCount(0, $a);
  }
}
