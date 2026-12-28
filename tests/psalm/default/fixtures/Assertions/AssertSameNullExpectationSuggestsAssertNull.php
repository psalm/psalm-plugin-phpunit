<?php

// assertSame with a null expectation suggests assertNull

namespace Assertions\AssertSameNullExpectationSuggestsAssertNull;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testNull(): void {
    $value = random_int(0, 1) ? 1 : null;
    // error: UnspecificNullAssertion "Use assertNull() instead of assertSame(null, ...)"
    $this->assertSame(null, $value);
    // error: UnspecificNullAssertion "Use assertNotNull() instead of assertNotSame(null, ...)"
    $this->assertNotSame(NULL, $value);
    // error: UnspecificNullAssertion "Use assertNull() instead of assertSame(null, ...)"
    self::assertSame(\null, $value);
  }
}
