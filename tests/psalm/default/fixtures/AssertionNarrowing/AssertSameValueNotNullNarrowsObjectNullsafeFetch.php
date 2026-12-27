<?php

// assertSame with a value that is not null narrows the object of a nullsafe fetch

namespace AssertionNarrowing\AssertSameValueNotNullNarrowsObjectNullsafeFetch;

use PHPUnit\Framework\TestCase;

final class Box {
  public string $name = '';
  public ?int $size = null;
}
final class MyTestCase extends TestCase {
  public function testNullsafe(?Box $box): void {
    $this->assertSame('x', $box?->name);
    $this->assertNull($box->size);
  }
}
