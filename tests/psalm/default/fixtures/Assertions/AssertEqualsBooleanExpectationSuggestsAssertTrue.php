<?php

// assertEquals with a boolean expectation suggests assertTrue and assertFalse

namespace Assertions\AssertEqualsBooleanExpectationSuggestsAssertTrue;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testBool(): void {
    $flag = random_int(0, 1) === 1;
    // error: UnspecificBooleanAssertion "Use assertTrue() instead of assertEquals(true, ...)"
    $this->assertEquals(true, $flag);
    // error: UnspecificBooleanAssertion "Use assertFalse() instead of assertEquals(false, ...)"
    $this->assertEquals(FALSE, $flag);
    // error: UnspecificBooleanAssertion "Use assertNotTrue() instead of assertNotEquals(true, ...)"
    $this->assertNotEquals(true, $flag);
    // error: UnspecificBooleanAssertion "Use assertNotFalse() instead of assertNotEquals(false, ...)"
    self::assertNotEquals(false, $flag);
    // error: UnspecificBooleanAssertion "Use assertTrue() instead of assertEquals(true, ...)"
    $this->assertEquals(true, true);
  }
}
