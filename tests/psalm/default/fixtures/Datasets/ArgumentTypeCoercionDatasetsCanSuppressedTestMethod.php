<?php

// An argument type coercion of the datasets can be suppressed on the test method

namespace Datasets\ArgumentTypeCoercionDatasetsCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => ['x'];
  }

  /**
   * @psalm-suppress ArgumentTypeCoercion
   * @param non-empty-string $s
   */
  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertNotEmpty($s);
  }
}
