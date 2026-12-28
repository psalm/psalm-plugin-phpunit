<?php

// an UnspecificEmptyAssertion can be suppressed in a docblock

namespace Assertions\UnspecificEmptyAssertionCanSuppressedDocblock;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /** @psalm-suppress UnspecificEmptyAssertion */
  public function check(?int $value, bool $flag): void {
    self::assertNotEmpty($flag);
  }
}
