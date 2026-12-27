<?php

// assertEmpty narrows arrays and scalars like empty

namespace AssertionNarrowing\AssertEmptyNarrowsArraysScalarsLikeEmpty;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param list<int> $list
   * @param array-key $key
   * @param scalar $scalar
   * @param array{k?: string} $shape
   */
  public function testEmpty(array $list, ?string $blank, int $number, bool $flag, int|string $key, string|int|float|bool $scalar, float|string $float, array $shape): void {
    self::assertEmpty($list); // error: UnspecificEmptyAssertion "Use assertCount(0, ...) instead of assertEmpty()"
    self::assertEmpty($blank);
    self::assertEmpty($number); // error: UnspecificEmptyAssertion "Use assertSame(0, ...) instead of assertEmpty()"
    self::assertEmpty($flag); // error: UnspecificEmptyAssertion "Use assertFalse() instead of assertEmpty()"
    self::assertEmpty($key);
    self::assertEmpty($scalar);
    self::assertEmpty($float);
    self::assertEmpty($shape); // error: UnspecificEmptyAssertion "Use assertCount(0, ...) instead of assertEmpty()"
    assertType('array<never, never>', $list);
    assertType('\'\'|\'0\'|null', $blank);
    assertType('0', $number);
    assertType('false', $flag);
    assertType('0|\'\'|\'0\'', $key);
    assertType('empty-scalar', $scalar);
    assertType('float|string', $float);
    assertType('array<never, never>', $shape);
  }
}
