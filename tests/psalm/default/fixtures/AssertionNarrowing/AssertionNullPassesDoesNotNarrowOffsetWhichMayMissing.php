<?php

// An assertion that null passes does not narrow an offset, which may be missing

namespace AssertionNarrowing\AssertionNullPassesDoesNotNarrowOffsetWhichMayMissing;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param list<int> $less
   * @param list<int> $atLeast
   * @param list<'a'|'b'> $notSame
   * @param list<string> $contained
   * @param list<string> $empty
   * @param list<array{id: int}> $rows
   * @param array{o: int, ...<string, int>} $open
   * @param array<string, 'a'|'b'> $map
   * @param array<string, string> $texts
   * @param array{k: 'a'|'b'} $required
   */
  public function testMissing(
    array $less,
    array $atLeast,
    array $notSame,
    array $contained,
    array $empty,
    array $rows,
    array $open,
    array $map,
    array $texts,
    array $required,
    string $key,
  ): void {
    self::assertLessThan(5, $less[1]);
    self::assertGreaterThanOrEqual(0, $atLeast[1]);
    self::assertNotSame('a', $notSame[0]);
    self::assertContains($contained[1], ['a', null]);
    self::assertEmpty($empty[1]);
    self::assertLessThanOrEqual(5, $rows[0]['id']);
    self::assertLessThan(5, $open['k']);
    self::assertNotSame('a', $map[$key]);
    self::assertEmpty($texts['maybe']);
    self::assertNotSame('a', $required['k']);
    if ($map[$key] === 'b') {
      echo 'b';
    }
    assertType('list<int>', $less);
    assertType('list<int>', $atLeast);
    assertType('list<\'a\'|\'b\'>', $notSame);
    assertType('list<string>', $contained);
    assertType('list<string>', $empty);
    assertType('list<array{id: int}>', $rows);
    assertType('array{o: int, ...<string, int>}', $open);
    assertType('array<string, \'a\'|\'b\'>', $map);
    assertType('array<string, string>', $texts);
    assertType('array{k: \'a\'|\'b\'}', $required);
    if ($texts['maybe'] === '') {
      echo 'empty';
    }
  }
}
