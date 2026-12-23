<?php

// Test parameters are not narrowed outside of test cases

namespace Narrowing\TestParametersNotNarrowedOutsideTestCases;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class NotATestCase {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1];
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(mixed $value): void {
    echo 1;
    assertType('mixed', $value);
  }
}
