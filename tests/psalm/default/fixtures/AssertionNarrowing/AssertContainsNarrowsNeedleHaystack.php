<?php

// assertContains narrows the needle and the haystack

namespace AssertionNarrowing\AssertContainsNarrowsNeedleHaystack;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

enum Suit { case Hearts; case Spades; }
final class MyTestCase extends TestCase {
  /**
   * @param list<'a'|'b'> $allowed
   * @param array<string, int> $map
   */
  public function testContains(string $value, array $allowed, array $map, mixed $suit): void {
    self::assertContains($value, $allowed);
    self::assertContains(1, $map);
    self::assertContains($suit, [Suit::Hearts, null]);
    assertType('\'a\'|\'b\'', $value);
    assertType('non-empty-list<\'a\'|\'b\'>', $allowed);
    assertType('non-empty-array<string, int>', $map);
    assertType('Suit::Hearts|null', $suit);
  }
}
