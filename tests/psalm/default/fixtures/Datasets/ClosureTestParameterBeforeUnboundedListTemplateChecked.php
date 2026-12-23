<?php

// A closure test parameter before an unbounded list template is checked against the list

namespace Datasets\ClosureTestParameterBeforeUnboundedListTemplateChecked;

use PHPUnit\Framework\TestCase;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{Closure(int): bool, list<string>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[static fn (int $i): bool => true, ['a']]];
  }

  /**
   * @template T
   * @param Closure(T): bool $p
   * @param list<T> $l
   */
  // error: InvalidArgument "Argument 1 of Datasets\ClosureTestParameterBeforeUnboundedListTemplateChecked\MyTestCase::testSomething expects Closure[impure](string):bool, Closure[impure](int):bool provided by Datasets\ClosureTestParameterBeforeUnboundedListTemplateChecked\MyTestCase::provide():(list<list{Closure[impure](int):bool, list<string>}>)"
  #[DataProvider('provide')]
  public function testSomething(Closure $p, array $l): void {
    $this->assertTrue(true);
  }
}
