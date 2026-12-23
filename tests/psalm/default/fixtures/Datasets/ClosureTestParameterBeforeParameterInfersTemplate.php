<?php

// A closure test parameter before the parameter that infers its template accepts the dataset

namespace Datasets\ClosureTestParameterBeforeParameterInfersTemplate;

use PHPUnit\Framework\TestCase;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{Closure(int): bool, list<int>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[static fn (int $k): bool => $k > 0, [1, 2]]];
  }

  /**
   * @template T of array-key
   * @param Closure(T): bool $predicate
   * @param list<T> $keys
   */
  #[DataProvider('provide')]
  public function testSomething(Closure $predicate, array $keys): void {
    $this->assertTrue(true);
  }
}
