<?php

// Test parameters are not narrowed in methods that PHPUnit does not run

namespace Narrowing\TestParametersNotNarrowedMethodsPHPUnitDoesNotRun;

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
  public function helper(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }

  #[Attributes\DataProvider('provide')]
  protected function testProtected(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }
}
