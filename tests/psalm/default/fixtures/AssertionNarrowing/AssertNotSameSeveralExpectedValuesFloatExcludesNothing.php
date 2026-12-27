<?php

// assertNotSame with several expected values or a float excludes nothing

namespace AssertionNarrowing\AssertNotSameSeveralExpectedValuesFloatExcludesNothing;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param 'a'|'b' $expected
   * @param 'a'|'b' $actual
   * @param 1|2|float $number
   */
  public function testNotSame(string $expected, string $actual, int|float $number): void {
    self::assertNotSame($expected, $actual);
    self::assertNotSame(1.0, $number);
    assertType('\'a\'|\'b\'', $actual);
    assertType('1|2|float', $number);
  }
}
