<?php

// A test parameter typed with the method's own templates accepts a matching dataset

namespace Datasets\TestParameterTypedMethodsOwnTemplatesAcceptsMatching;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{iterable<int, int>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[[1, 2]]];
  }

  /**
   * @template Tk of array-key
   * @template Tv
   * @param iterable<Tk, Tv> $iterable
   */
  #[DataProvider('provide')]
  public function testSomething(iterable $iterable): void {
    $this->assertGreaterThan(0, iterator_count($iterable));
  }
}
