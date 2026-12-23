<?php

// assertSame and assertEquals with count() suggest assertCount

namespace Assertions\AssertSameAssertEqualsCountSuggestAssertCount;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testCount(): void {
    $lines = ['a', 'b', 'c'];
    $collection = new \ArrayObject($lines);
    // error: UnspecificCountAssertion "Use assertCount() instead of assertSame(..., count(...))"
    $this->assertSame(3, count($lines));
    // error: UnspecificCountAssertion "Use assertCount() instead of assertEquals(..., count(...))"
    $this->assertEquals(3, \count($lines));
    // error: UnspecificCountAssertion "Use assertNotCount() instead of assertNotSame(..., count(...))"
    $this->assertNotSame(2, count($lines));
    // error: UnspecificCountAssertion "Use assertNotCount() instead of assertNotEquals(..., count(...))"
    $this->assertNotEquals(2, count($lines));
    // error: UnspecificCountAssertion "Use assertCount() instead of assertSame(..., count(...))"
    $this->assertSame(3, $collection->count());
  }
}
