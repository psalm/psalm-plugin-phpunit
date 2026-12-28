<?php

// count() as the first argument suggests assertCount only for an int literal or another count()

namespace Assertions\CountFirstArgumentSuggestsAssertCountOnlyIntLiteral;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  private const TWO = 2;

  public function testOrder(): void {
    $int = random_int(0, 5);
    $two = 2;
    $lines = array_fill(0, random_int(1, 5), 'a');
    $collection = new \ArrayObject($lines);
    $this->assertSame(count($lines), $int);
    $this->assertNotSame($collection->count(), $int);
    $this->assertSame(count($lines), $two);
    $this->assertSame(count($lines), self::TWO);
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type int"
    $this->assertEquals(count($lines), $int);
    // error: UnspecificEqualsAssertion "Use assertNotSame() instead of assertNotEquals(), both arguments are of type int"
    $this->assertNotEquals(count($lines), $int);
    // error: UnspecificCountAssertion "Use assertCount() instead of assertSame(..., count(...))"
    $this->assertSame($int, count($lines));
    // error: UnspecificCountAssertion "Use assertNotCount() instead of assertNotSame(count(...), ...)"
    $this->assertNotSame(count($lines), 2);
    // error: UnspecificCountAssertion "Use assertCount() instead of assertEquals(count(...), ...)"
    $this->assertEquals(count($lines), 2);
    // error: UnspecificCountAssertion "Use assertCount() instead of assertSame(..., count(...))"
    $this->assertSame(count($lines), $collection->count());
  }
}
