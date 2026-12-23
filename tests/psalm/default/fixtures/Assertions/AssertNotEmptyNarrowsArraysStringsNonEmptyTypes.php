<?php

// assertNotEmpty narrows arrays and strings to non-empty types

namespace Assertions\AssertNotEmptyNarrowsArraysStringsNonEmptyTypes;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /** @param list<int>|null $list */
  public function testList(?array $list, string $string): void {
    self::assertNotEmpty($list);
    self::assertNotEmpty($string);
    assertType('non-empty-list<int>', $list);
    assertType('non-falsy-string', $string);
  }
}
