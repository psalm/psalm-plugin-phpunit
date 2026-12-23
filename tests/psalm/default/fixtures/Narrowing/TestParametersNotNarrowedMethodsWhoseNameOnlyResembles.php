<?php

// Test parameters are not narrowed in methods whose name only resembles test in another case

namespace Narrowing\TestParametersNotNarrowedMethodsWhoseNameOnlyResembles;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1];
  }

  #[Attributes\DataProvider('provide')]
  public function TestHelper(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }
}
