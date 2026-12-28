<?php

// Assertion suggestions do not depend on the argument order

namespace Assertions\AssertionSuggestionsDoNotDependArgumentOrder;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testOrder(): void {
    $value = random_int(0, 1) ? 1 : null;
    $flag = random_int(0, 1) === 1;
    $int = random_int(0, 1);
    $lines = ['a', 'b', 'c'];
    $collection = new \ArrayObject($lines);
    // error: UnspecificNullAssertion "Use assertNull() instead of assertSame(..., null)"
    $this->assertSame($value, null);
    // error: UnspecificBooleanAssertion "Use assertTrue() instead of assertSame(..., true)"
    $this->assertSame($flag, true);
    // error: UnspecificBooleanAssertion "Use assertTrue() instead of assertEquals(..., true)"
    $this->assertEquals($flag, true);
    // error: UnspecificCountAssertion "Use assertCount() instead of assertSame(count(...), ...)"
    $this->assertSame(count($lines), 3);
    // error: UnspecificCountAssertion "Use assertNotCount() instead of assertNotEquals(count(...), ...)"
    $this->assertNotEquals($collection->count(), 2);
    $this->assertEquals($int, true);
    $this->assertEquals($int ? true : null, true);
    $this->assertEquals($int, null);
    $this->assertSame(count($lines), '3');
  }
}
