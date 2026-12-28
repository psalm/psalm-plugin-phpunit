<?php

// assertNotEmpty with one possible falsy value suggests a precise assertion

namespace Assertions\AssertNotEmptyOnePossibleFalsyValueSuggestsPrecise;

use PHPUnit\Framework\TestCase;

final class Item {}

final class MyTestCase extends TestCase {
  /** @param non-decimal-int-string $word */
  public function check(?Item $item, bool $flag, Item|false $found, int $int, int|true $enabled, string $word): void {
    self::assertNotEmpty($item); // error: UnspecificEmptyAssertion "Use assertNotNull() instead of assertNotEmpty()"
    self::assertNotEmpty($flag); // error: UnspecificEmptyAssertion "Use assertTrue() instead of assertNotEmpty()"
    self::assertNotEmpty($found); // error: UnspecificEmptyAssertion "Use assertNotFalse() instead of assertNotEmpty()"
    // error: UnspecificEmptyAssertion "Use assertNotSame(0, ...) instead of assertNotEmpty()"
    self::assertNotEmpty($int);
    // error: UnspecificEmptyAssertion "Use assertNotSame(0, ...) instead of assertNotEmpty()"
    self::assertNotEmpty($enabled);
    self::assertNotEmpty($word);
  }
}
