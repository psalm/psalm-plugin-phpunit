<?php

// Named arguments narrow nothing

namespace AssertionNarrowing\NamedArgumentsNarrowNothing;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param list<int> $list
   */
  public function testNamed(array $list): void {
    // error: NamedArgumentNotAllowed "Method AssertionNarrowing\NamedArgumentsNarrowNothing\MyTestCase::assertCount called with named argument haystack"
    self::assertCount(1, haystack: $list);
    assertType('list<int>', $list);
  }
}
