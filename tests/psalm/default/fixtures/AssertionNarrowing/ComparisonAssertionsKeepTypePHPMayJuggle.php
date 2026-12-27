<?php

// The comparison assertions keep a type that PHP may juggle

namespace AssertionNarrowing\ComparisonAssertionsKeepTypePHPMayJuggle;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  public function testCompare(int|float $number, ?int $nullable, int|string $either, int $actual, int $limit): void {
    self::assertGreaterThan(0, $number);
    self::assertLessThan(5, $nullable);
    self::assertGreaterThanOrEqual(0, $either);
    self::assertGreaterThan($limit, $actual);
    assertType('int|float', $number);
    assertType('int|null', $nullable);
    assertType('int|string', $either);
    assertType('int', $actual);
  }
}
