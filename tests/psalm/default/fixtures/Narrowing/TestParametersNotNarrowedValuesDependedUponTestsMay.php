<?php

// Test parameters are not narrowed to values that depended-upon tests may replace

namespace Narrowing\TestParametersNotNarrowedValuesDependedUponTestsMay;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  /**
   * @return iterable<int, array<int, int>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [];
  }

  #[Attributes\DataProvider('provide')]
  #[Attributes\Depends('testOne')]
  public function testSomething(mixed $value, mixed $dependency): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
    assertType('mixed', $dependency);
  }
}
