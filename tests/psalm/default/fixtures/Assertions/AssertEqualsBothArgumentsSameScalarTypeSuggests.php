<?php

// assertEquals with both arguments of the same scalar type suggests assertSame

namespace Assertions\AssertEqualsBothArgumentsSameScalarTypeSuggests;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testScalars(): void {
    $int = random_int(0, 1);
    $text = (string) $int;
    $float = (float) $int;
    $flag = $int === 1;
    $choice = $int ? 'a' : 'b';
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type int"
    $this->assertEquals(1, $int);
    // error: UnspecificEqualsAssertion "Use assertNotSame() instead of assertNotEquals(), both arguments are of type int"
    $this->assertNotEquals($int, 2);
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type int"
    self::assertEquals($int, $int);
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type int"
    static::assertEquals($int, $int);
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type int"
    \PHPUnit\Framework\Assert::assertEquals($int, $int);
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type string"
    $this->assertEquals('a', $text);
    // error: UnspecificEqualsAssertion "Use assertNotSame() instead of assertNotEquals(), both arguments are of type string"
    $this->assertNotEquals($text, strrev($text));
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type string"
    $this->assertEquals($choice, $text);
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type float"
    $this->assertEquals(0.5, $float);
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type float"
    $this->assertEquals($float, $float);
    // error: UnspecificEqualsAssertion "Use assertSame() instead of assertEquals(), both arguments are of type bool"
    $this->assertEquals($flag, !$flag);
  }
}
