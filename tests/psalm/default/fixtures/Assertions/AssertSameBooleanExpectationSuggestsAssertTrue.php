<?php

// assertSame with a boolean expectation suggests assertTrue and assertFalse

namespace Assertions\AssertSameBooleanExpectationSuggestsAssertTrue;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testBool(): void {
    $flag = random_int(0, 1) === 1;
    // error: UnspecificBooleanAssertion "Use assertTrue() instead of assertSame(true, ...)"
    $this->assertSame(true, $flag);
    // error: UnspecificBooleanAssertion "Use assertFalse() instead of assertSame(false, ...)"
    $this->assertSame(false, $flag);
    // error: UnspecificBooleanAssertion "Use assertNotTrue() instead of assertNotSame(true, ...)"
    $this->assertNotSame(true, $flag);
    // error: UnspecificBooleanAssertion "Use assertNotFalse() instead of assertNotSame(false, ...)"
    self::assertNotSame(FALSE, $flag);
  }
}
