<?php

// A named dataset value that is a parent type of the parameter type is an argument type coercion

namespace Datasets\NamedDatasetValueParentTypeParameterTypeArgumentType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{s: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => ['s' => 'a'];
  }

  /** @param non-empty-string $s */
  // error: ArgumentTypeCoercion "Argument 1 ($s) of Datasets\NamedDatasetValueParentTypeParameterTypeArgumentType\MyTestCase::testSomething expects non-empty-string, but parent type string provided by Datasets\NamedDatasetValueParentTypeParameterTypeArgumentType\MyTestCase::provide():(iterable[pure]<string, array{s: string}>)"
  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertNotSame('', $s);
  }
}
