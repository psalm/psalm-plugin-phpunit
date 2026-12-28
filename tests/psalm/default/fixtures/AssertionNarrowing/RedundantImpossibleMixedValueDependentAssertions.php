<?php

// Redundant, impossible and mixed value-dependent assertions are not reported

namespace AssertionNarrowing\RedundantImpossibleMixedValueDependentAssertions;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param array{k: int} $shape
   * @param int<5, 9> $id
   * @param 'a' $letter
   * @param list<int> $ints
   */
  public function testRedundant(array $shape, int $id, string $letter, array $ints, string $text, mixed $mixed): void {
    self::assertArrayHasKey('k', $shape);
    self::assertArrayHasKey('z', $shape);
    self::assertArrayNotHasKey('k', $shape);
    self::assertCount(1, $shape);
    self::assertCount(3, $shape);
    self::assertEmpty($shape);
    self::assertGreaterThan(0, $id);
    self::assertGreaterThan(20, $id);
    self::assertNotSame('a', $letter);
    self::assertNotSame('b', $letter);
    self::assertContains($text, $ints);
    self::assertEmpty($mixed);
    self::assertNotSame(1, $mixed);
    self::assertLessThan(1, $mixed);
    assertType('array{k: int}', $shape);
    assertType('int<5, 9>', $id);
    assertType('\'a\'', $letter);
    assertType('string', $text);
    assertType('mixed', $mixed);
  }
}
