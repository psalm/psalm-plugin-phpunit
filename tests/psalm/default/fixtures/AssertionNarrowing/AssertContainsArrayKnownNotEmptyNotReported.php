<?php

// assertContains on an array known not to be empty is not reported

namespace AssertionNarrowing\AssertContainsArrayKnownNotEmptyNotReported;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @param array{k: int} $shape
   * @param non-empty-list<int> $list
   */
  public function testContains(array $shape, array $list): void {
    self::assertContains(1, $shape);
    self::assertContainsEquals('1', $list);
  }
}
