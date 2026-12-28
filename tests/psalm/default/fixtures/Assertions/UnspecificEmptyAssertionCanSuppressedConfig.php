<?php

// an UnspecificEmptyAssertion can be suppressed in the config

namespace Assertions\UnspecificEmptyAssertionCanSuppressedConfig;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function check(bool $flag): void {
    self::assertEmpty($flag);
  }
}
