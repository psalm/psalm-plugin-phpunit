<?php

// assertNotEmpty keeps its narrowing where no replacement gives it

namespace Assertions\AssertNotEmptyKeepsNarrowingWhereNoReplacementGives;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @param list<int> $list
   * @param int<0, max> $count
   * @param non-empty-string $text
   * @param ''|'a' $letter
   */
  public function check(array $list, int $count, string $text, string $letter): void {
    self::assertNotEmpty($list);
    self::assertNotEmpty($count);
    self::assertNotEmpty($text);
    self::assertNotEmpty($letter);
    self::narrowed($list, $count, $text, $letter);
  }

  /**
   * @param non-empty-list<int> $list
   * @param positive-int $count
   * @param non-falsy-string $text
   * @param 'a' $letter
   */
  private static function narrowed(array $list, int $count, string $text, string $letter): void { echo 1; }
}
