<?php

// Assertion suggestions can be suppressed

namespace Assertions\AssertionSuggestionsCanSuppressed;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testSuppressed(): void {
    $value = random_int(0, 1) ? 1 : null;
    $flag = random_int(0, 1) === 1;
    $lines = ['a'];
    /** @psalm-suppress UnspecificNullAssertion */
    $this->assertSame(null, $value);
    /** @psalm-suppress UnspecificBooleanAssertion */
    $this->assertSame(true, $flag);
    /** @psalm-suppress UnspecificCountAssertion */
    $this->assertSame(1, count($lines));
    /** @psalm-suppress UnspecificEqualsAssertion */
    $this->assertEquals(1, random_int(0, 1));
  }
}
