<?php

// assertEmpty with one possible falsy value suggests a precise assertion

namespace Assertions\AssertEmptyOnePossibleFalsyValueSuggestsPrecise;

use PHPUnit\Framework\TestCase;

final class Item {}

final class MyTestCase extends TestCase {
  /**
   * @param ''|'a' $empty
   * @param non-empty-string $zero
   * @param list<int> $list
   * @param non-decimal-int-string $word
   */
  public function check(?Item $item, bool $flag, Item|false $found, int $int, string $empty, string $zero, array $list, string $word): void {
    self::assertEmpty($item); // error: UnspecificEmptyAssertion "Use assertNull() instead of assertEmpty()"
    self::assertEmpty($flag); // error: UnspecificEmptyAssertion "Use assertFalse() instead of assertEmpty()"
    self::assertEmpty($found); // error: UnspecificEmptyAssertion "Use assertFalse() instead of assertEmpty()"
    self::assertEmpty($int); // error: UnspecificEmptyAssertion "Use assertSame(0, ...) instead of assertEmpty()"
    self::assertEmpty($empty); // error: UnspecificEmptyAssertion "Use assertSame('', ...) instead of assertEmpty()"
    self::assertEmpty($zero); // error: UnspecificEmptyAssertion "Use assertSame('0', ...) instead of assertEmpty()"
    self::assertEmpty($list); // error: UnspecificEmptyAssertion "Use assertCount(0, ...) instead of assertEmpty()"
    self::assertEmpty($word); // error: UnspecificEmptyAssertion "Use assertSame('', ...) instead of assertEmpty()"
  }

  public function receivers(MyTestCase|Helper $union, ?MyTestCase $nullable, ?Item $item): void {
    $union->assertEmpty($item); // error: UnspecificEmptyAssertion "Use assertNull() instead of assertEmpty()"
    $nullable?->assertEmpty($item); // error: UnspecificEmptyAssertion "Use assertNull() instead of assertEmpty()"
  }
}

final class Helper {
  public function assertEmpty(mixed $actual): void { echo 1; }
}
