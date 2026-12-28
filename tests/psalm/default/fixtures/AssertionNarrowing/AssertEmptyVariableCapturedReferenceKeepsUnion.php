<?php

// assertEmpty narrows a union captured by reference, as a copy of it does not change with the next call

namespace AssertionNarrowing\AssertEmptyVariableCapturedReferenceKeepsUnion;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testState(): void {
    $state = [];
    $finish = static function () use (&$state): void {
      $state = 'done';
    };
    self::assertEmpty($state);
    $before = $state;
    $finish();
    self::assertCount(0, $before);
  }
}
