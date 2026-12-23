<?php

// assertEquals with different, mixed, nullable or non-scalar arguments is not reported

namespace Assertions\AssertEqualsDifferentMixedNullableNonScalarArguments;

use PHPUnit\Framework\TestCase;

enum Suit: string {
  case Hearts = 'h';
}

final class MyTestCase extends TestCase {
  public function testOthers(): void {
    $int = random_int(0, 1);
    $text = (string) $int;
    $float = (float) $int;
    $maybeInt = $int ? 1 : null;
    $intOrText = $int ? 1 : 'a';
    $this->assertEquals(1, $text);
    $this->assertEquals(1, $float);
    $this->assertEquals(true, $int);
    $this->assertNotEquals(false, $text);
    $this->assertEquals(true, $int ? true : null);
    $this->assertEquals(0, $maybeInt);
    $this->assertEquals($maybeInt, $int);
    $this->assertEquals(null, $int);
    $this->assertEquals(1, $intOrText);
    $this->assertEquals($intOrText, $intOrText);
    $this->assertEquals(1, json_decode('1'));
    $this->assertEquals([1], [1]);
    $this->assertEquals(new \stdClass(), new \stdClass());
    $this->assertEquals(Suit::Hearts, Suit::Hearts);
    $this->assertEqualsWithDelta(1.0, $float, 0.1);
    $this->assertEqualsIgnoringCase('a', $text);
    $this->assertEquals(expected: 1, actual: $int);
    $this->assertEquals(...[1, $int]);
    $check = $this->assertEquals(...);
    $check(1, $int);
    $this->assertSame(1, $int);
  }
}
