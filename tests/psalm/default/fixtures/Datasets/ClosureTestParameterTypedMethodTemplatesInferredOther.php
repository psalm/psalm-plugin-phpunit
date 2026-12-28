<?php

// A closure test parameter typed with method templates is inferred from the other dataset values

namespace Datasets\ClosureTestParameterTypedMethodTemplatesInferredOther;

use PHPUnit\Framework\TestCase;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{array<int, string>, Closure(int, string): bool}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[['a'], static fn (int $k, string $v): bool => $k === 0 && $v === 'a']];
  }

  /**
   * @template Tk of array-key
   * @template Tv
   * @param array<Tk, Tv> $array
   * @param (Closure(Tk, Tv): bool)|null $predicate
   */
  #[DataProvider('provide')]
  public function testSomething(array $array, ?Closure $predicate): void {
    $this->assertTrue(true);
  }
}
