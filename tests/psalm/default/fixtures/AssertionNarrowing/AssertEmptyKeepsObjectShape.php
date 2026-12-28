<?php

// assertEmpty on a property of an object shape does not change the shape, which another variable may hold

namespace AssertionNarrowing\AssertEmptyKeepsObjectShape;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /** @param object{events: list<string>} $log */
  public function testAlias(object $log): void {
    self::assertEmpty($log->events); // error: UnspecificEmptyAssertion "Use assertCount(0, ...) instead of assertEmpty()"
    $alias = $log;
    $log->events[] = 'a';
    self::assertSame(['a'], $alias->events);
  }
}
