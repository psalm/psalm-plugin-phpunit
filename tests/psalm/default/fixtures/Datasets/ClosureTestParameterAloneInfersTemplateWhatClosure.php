<?php

// A closure test parameter alone infers its template from what the closure accepts

namespace Datasets\ClosureTestParameterAloneInfersTemplateWhatClosure;

use PHPUnit\Framework\TestCase;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{Closure(int): bool}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[static fn (int $k): bool => $k > 0]];
  }

  /**
   * @template T of array-key
   * @param Closure(T): bool $predicate
   */
  #[DataProvider('provide')]
  public function testSomething(Closure $predicate): void {
    $this->assertTrue(true);
  }
}
