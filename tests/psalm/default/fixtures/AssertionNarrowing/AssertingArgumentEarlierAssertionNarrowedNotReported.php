<?php

// Asserting on an argument that an earlier assertion narrowed is not reported

namespace AssertionNarrowing\AssertingArgumentEarlierAssertionNarrowedNotReported;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param list<string> $list
   * @param list<int> $counted
   * @param array{k?: int} $shape
   * @param list<int> $empty
   */
  public function testTwice(array $list, array $counted, array $shape, array $empty): void {
    self::assertContains('x', $list);
    self::assertContains('y', $list);
    self::assertContainsEquals('x', $list);
    self::assertNotEmpty($list);
    self::assertCount(2, $counted);
    self::assertCount(2, $counted);
    self::assertNotEmpty($counted);
    self::assertArrayHasKey('k', $shape);
    self::assertArrayHasKey('k', $shape);
    self::assertNotEmpty($shape);
    self::assertEmpty($empty); // error: UnspecificEmptyAssertion "Use assertCount(0, ...) instead of assertEmpty()"
    self::assertCount(0, $empty);
    assertType('non-empty-list<string>', $list);
    assertType('list{int, int}', $counted);
    assertType('array{k: int}', $shape);
    assertType('array<never, never>', $empty);
  }
}
