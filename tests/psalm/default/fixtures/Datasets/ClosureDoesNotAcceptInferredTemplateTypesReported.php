<?php

// A closure that does not accept the inferred template types is reported

namespace Datasets\ClosureDoesNotAcceptInferredTemplateTypesReported;

use PHPUnit\Framework\TestCase;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{array<int, string>, Closure(string, string): bool}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[['a'], static fn (string $k, string $v): bool => $k === $v]];
  }

  /**
   * @template Tk of array-key
   * @template Tv
   * @param array<Tk, Tv> $array
   * @param Closure(Tk, Tv): bool $predicate
   */
  // error: InvalidArgument "Argument 2 of Datasets\ClosureDoesNotAcceptInferredTemplateTypesReported\MyTestCase::testSomething expects Closure[impure](int, string):bool, Closure[impure](string, string):bool provided by Datasets\ClosureDoesNotAcceptInferredTemplateTypesReported\MyTestCase::provide():(list<list{array<int, string>, Closure[impure](string, string):bool}>)"
  #[DataProvider('provide')]
  public function testSomething(array $array, Closure $predicate): void {
    $this->assertTrue(true);
  }
}
