<?php

// Optional positional entries that can only land in a variadic parameter are checked

namespace NamedDatasets\OptionalPositionalEntriesCanOnlyLandVariadicParameter;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0: int, 1?: bool, x: string}>
   * @psalm-pure
   */
  public static function optional(): iterable {
    return [[1, 'x' => 'foo']];
  }

  /**
   * @return iterable<int, array{0: int, 1?: string, 2: bool, x: string}>
   * @psalm-pure
   */
  public static function shifting(): iterable {
    return [[1, 'a', true, 'x' => 'foo']];
  }

  // error: InvalidArgument "Argument 2 of NamedDatasets\OptionalPositionalEntriesCanOnlyLandVariadicParameter\MyTestCase::testSomething expects string, bool provided by NamedDatasets\OptionalPositionalEntriesCanOnlyLandVariadicParameter\MyTestCase::optional():(iterable<int, array{0: int, 1?: bool, x: string}>)"
  #[DataProvider('optional')]
  // error: InvalidArgument "Argument 3 of NamedDatasets\OptionalPositionalEntriesCanOnlyLandVariadicParameter\MyTestCase::testSomething expects string, bool provided by NamedDatasets\OptionalPositionalEntriesCanOnlyLandVariadicParameter\MyTestCase::shifting():(iterable<int, array{0: int, 1?: string, 2: bool, x: string}>)"
  #[DataProvider('shifting')]
  public function testSomething(int $a, string ...$rest): void {
    $this->assertNotEmpty($a . implode($rest));
  }
}
