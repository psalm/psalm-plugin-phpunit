<?php

// assertArrayHasKey defines the offset like array_key_exists

namespace AssertionNarrowing\AssertArrayHasKeyDefinesOffsetLikeArrayKeyExists;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param array{k?: int, o: int} $shape
   * @param array{k?: ?int} $nullable
   * @param array<string, int> $map
   * @param list<int> $list
   * @param array<array-key, int> $any
   */
  public function testKey(array $shape, array $nullable, array $map, array $list, array $any, int|string $key): void {
    self::assertArrayHasKey('k', $shape);
    self::assertArrayHasKey('k', $nullable);
    self::assertArrayHasKey('k', $map);
    self::assertArrayHasKey('1', $list);
    self::assertArrayHasKey($key, $any);
    assertType('array{k: int, o: int}', $shape);
    assertType('array{k: ?int}', $nullable);
    assertType('array{k: int, ...<string, int>}', $map);
    assertType('list{int, int, ...<int>}', $list);
    assertType('non-empty-array<array-key, int>', $any);
  }
}
