<?php

// Every spelling of the assertion call narrows

namespace AssertionNarrowing\EverySpellingAssertionCallNarrows;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param list<int> $a
   * @param list<int> $b
   * @param list<int> $c
   * @param list<int> $d
   * @param list<int> $e
   */
  public function testSpellings(array $a, array $b, array $c, array $d, array $e, TestCase $other): void {
    $this->assertCount(1, $a);
    static::assertCount(1, $b);
    parent::assertCount(1, $c);
    \PHPUnit\Framework\Assert::assertCount(1, $d, 'message');
    $other->ASSERTCOUNT(1, $e);
    assertType('list{int}', $a);
    assertType('list{int}', $b);
    assertType('list{int}', $c);
    assertType('list{int}', $d);
    assertType('list{int}', $e);
  }
}
