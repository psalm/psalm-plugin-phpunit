<?php

// assertCount and assertNotCount narrow arrays like count

namespace AssertionNarrowing\AssertCountAssertNotCountNarrowArraysLikeCount;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param list<int> $two
   * @param list<int> $none
   * @param array<string, int> $map
   * @param list<int> $some
   * @param list{0: int, 1?: int} $one
   */
  public function testCount(array $two, array $none, array $map, array $some, array $one): void {
    self::assertCount(2, $two);
    self::assertCount(0, $none);
    self::assertCount(2, $map);
    self::assertNotCount(0, $some);
    self::assertNotCount(2, $one);
    assertType('list{int, int}', $two);
    assertType('array<never, never>', $none);
    assertType('non-empty-array<string, int>', $map);
    assertType('non-empty-list<int>', $some);
    assertType('list{int}', $one);
  }
}
