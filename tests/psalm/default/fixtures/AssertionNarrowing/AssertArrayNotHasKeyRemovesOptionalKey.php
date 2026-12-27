<?php

// assertArrayNotHasKey removes an optional key

namespace AssertionNarrowing\AssertArrayNotHasKeyRemovesOptionalKey;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param array{k?: int, o: int} $shape
   */
  public function testKey(array $shape): void {
    self::assertArrayNotHasKey('k', $shape);
    assertType('array{o: int}', $shape);
  }
}
