<?php

// assertSame on a nullsafe fetch still narrows the actual value

namespace AssertionNarrowing\AssertSameNullsafeFetchStillNarrowsActualValue;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class Box {
  public string $name = '';
  public ?int $size = null;
}
final class MyTestCase extends TestCase {
  /**
   * @param array{name: string} $row
   */
  public function testActual(string $name, array $row, ?Box $box): void {
    $this->assertSame('x', $name);
    $this->assertSame('y', $row['name']);
    $this->assertSame('x', $box?->name);
    $this->assertSame('z', $box->name);
    $boxName = $box->name;
    assertType('\'x\'', $name);
    assertType('array{name: \'y\'}', $row);
    assertType('\'z\'', $boxName);
  }
}
