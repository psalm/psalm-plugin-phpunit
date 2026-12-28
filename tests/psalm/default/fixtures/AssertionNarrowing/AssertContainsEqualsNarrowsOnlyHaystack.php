<?php

// assertContainsEquals narrows only the haystack

namespace AssertionNarrowing\AssertContainsEqualsNarrowsOnlyHaystack;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param list<'1'|'2'> $list
   */
  public function testContains(int|string $value, array $list): void {
    self::assertContainsEquals($value, $list);
    assertType('int|string', $value);
    assertType('non-empty-list<\'1\'|\'2\'>', $list);
  }
}
