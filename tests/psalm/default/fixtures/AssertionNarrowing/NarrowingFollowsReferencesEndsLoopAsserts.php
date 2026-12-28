<?php

// Narrowing follows references and ends with the loop that asserts

namespace AssertionNarrowing\NarrowingFollowsReferencesEndsLoopAsserts;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @param list<int> $list
   * @param list<array{k?: int}> $rows
   * @param list<int> $queue
   */
  public function testFlow(array $list, array $rows, array $queue, int $steps): void {
    $alias = &$list;
    self::assertCount(1, $list);
    foreach ($rows as $row) {
      self::assertArrayHasKey('k', $row);
      assertType('array{k: int}', $row);
    }
    assertType('list{int}', $alias);
    for ($i = 0; $i < $steps; $i++) {
      self::assertCount(0, $queue);
      $queue[] = 1;
    }
    assertType('list<array{k?: int}>', $rows);
    assertType('list<int>', $queue);
  }
}
