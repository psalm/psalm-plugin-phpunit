<?php

// Test parameters follow the visibility a trait method is imported with

namespace Narrowing\TestParametersFollowVisibilityTraitMethodImported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

trait MyTestTrait {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1];
  }

  #[Attributes\DataProvider('provide')]
  protected function something(mixed $value): void {
    /** @psalm-trace $value */
    $this->assertTrue(true); // error: Trace "$value: int"
  }

  #[Attributes\DataProvider('provide')]
  public function testHidden(mixed $other): void {
    /** @psalm-trace $other */
    $this->assertTrue(true); // error: Trace "$other: mixed"
  }
}

final class MyTestCase extends TestCase {
  use MyTestTrait {
    something as public testSomething;
    testHidden as private;
  }
}
