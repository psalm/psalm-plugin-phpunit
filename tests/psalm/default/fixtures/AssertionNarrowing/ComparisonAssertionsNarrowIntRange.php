<?php

// The comparison assertions narrow an int to a range

namespace AssertionNarrowing\ComparisonAssertionsNarrowIntRange;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  public function testCompare(int $greater, int $atLeast, int $less, int $atMost): void {
    self::assertGreaterThan(0, $greater);
    self::assertGreaterThanOrEqual(0, $atLeast);
    self::assertLessThan(5, $less);
    self::assertLessThanOrEqual(5, $atMost);
    assertType('int<1, max>', $greater);
    assertType('int<0, max>', $atLeast);
    assertType('int<min, 4>', $less);
    assertType('int<min, 5>', $atMost);
  }
}
