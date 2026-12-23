<?php

// A nullable list provider value is an argument type coercion

namespace Datasets\NullableListProviderValueArgumentTypeCoercion;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{array<int, ?int>}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => [[]];
  }

  /** @param list<?int> $a */
  // error: ArgumentTypeCoercion "Argument 1 of Datasets\NullableListProviderValueArgumentTypeCoercion\MyTestCase::testSomething expects list<int|null>, but parent type array<int, int|null> provided by Datasets\NullableListProviderValueArgumentTypeCoercion\MyTestCase::provide():(iterable[pure]<string, list{array<int, int|null>}>)"
  #[DataProvider('provide')]
  public function testSomething(array $a): void {
    $this->assertCount(0, $a);
  }
}
