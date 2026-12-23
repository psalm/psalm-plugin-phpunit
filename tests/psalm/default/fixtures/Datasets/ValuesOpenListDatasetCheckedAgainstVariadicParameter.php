<?php

// The values of an open list dataset are checked against a variadic parameter

namespace Datasets\ValuesOpenListDatasetCheckedAgainstVariadicParameter;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, non-empty-list<string>>
   * @psalm-pure
   */
  public static function ok(): iterable {
    yield 'x' => ['a', 'b', 'c'];
  }

  /**
   * @return iterable<string, non-empty-list<int>>
   * @psalm-pure
   */
  public static function wrong(): iterable {
    yield 'x' => [1, 2, 3];
  }

  #[DataProvider('ok')]
  public function testOk(string $a, string ...$rest): void {
    $this->assertSame($a, $rest[0] ?? $a);
  }

  // error: InvalidArgument "Argument 1 of Datasets\ValuesOpenListDatasetCheckedAgainstVariadicParameter\MyTestCase::testWrong expects string, int provided by Datasets\ValuesOpenListDatasetCheckedAgainstVariadicParameter\MyTestCase::wrong():(iterable[pure]<string, non-empty-list<int>>)"
  // error: InvalidArgument "Argument 2 of Datasets\ValuesOpenListDatasetCheckedAgainstVariadicParameter\MyTestCase::testWrong expects string, int provided by Datasets\ValuesOpenListDatasetCheckedAgainstVariadicParameter\MyTestCase::wrong():(iterable[pure]<string, non-empty-list<int>>)"
  #[DataProvider('wrong')]
  public function testWrong(string $a, string ...$rest): void {
    $this->assertSame($a, $rest[0] ?? $a);
  }
}
