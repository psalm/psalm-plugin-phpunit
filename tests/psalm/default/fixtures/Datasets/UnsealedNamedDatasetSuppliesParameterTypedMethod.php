<?php

// An unsealed named dataset supplies a parameter typed with a method template

namespace Datasets\UnsealedNamedDatasetSuppliesParameterTypedMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{a: int, ...<string, int>}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield ['a' => 1, 'b' => 2];
  }

  /**
   * @template T of int
   * @param T $b
   */
  #[DataProvider('provide')]
  public function testSomething(int $a, int $b): void {
    $this->assertSame($a, $b);
  }
}
