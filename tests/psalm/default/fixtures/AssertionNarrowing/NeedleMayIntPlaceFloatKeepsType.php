<?php

// A needle that may be an int in place of a float keeps its type

namespace AssertionNarrowing\NeedleMayIntPlaceFloatKeepsType;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param list<int|string> $mixed
   * @param list<float> $floats
   * @param list<list<float>> $nested
   * @param list<int>|string $row
   */
  public function testContains(float|string $value, int|string $number, array $mixed, array $floats, array $nested, array|string $row): void {
    self::assertContains($value, $mixed);
    self::assertContains($number, $floats);
    self::assertContains($row, $nested);
    assertType('float|string', $value);
    assertType('int|string', $number);
    assertType('list<int>|string', $row);
  }
}
