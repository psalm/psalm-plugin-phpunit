<?php

// A mixed array value is a mixed argument type coercion

namespace Datasets\MixedArrayValueMixedArgumentTypeCoercion;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{array<string, mixed>}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => [[]];
  }

  /** @param array<string, string> $a */
  // error: MixedArgumentTypeCoercion "Argument 1 of Datasets\MixedArrayValueMixedArgumentTypeCoercion\MyTestCase::testSomething expects array<string, string>, but parent type array<string, mixed> provided by Datasets\MixedArrayValueMixedArgumentTypeCoercion\MyTestCase::provide():(iterable[pure]<string, list{array<string, mixed>}>)"
  #[DataProvider('provide')]
  public function testSomething(array $a): void {
    $this->assertCount(0, $a);
  }
}
