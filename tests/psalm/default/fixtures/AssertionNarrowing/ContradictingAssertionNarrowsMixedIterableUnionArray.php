<?php

// A contradicting assertion narrows mixed, an iterable and a union to an array

namespace AssertionNarrowing\ContradictingAssertionNarrowsMixedIterableUnionArray;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class Queue {
  public mixed $mixed = null;
  /** @var iterable<string> */
  public iterable $names = [];
  /** @var array<string, int>|string */
  public array|string $union = '';
  public static mixed $shared = null;

  public static function push(): void {
    echo 'pushes to a queue';
  }
}

final class MyTestCase extends TestCase {
  public function testPush(Queue $queue): void {
    $queue->mixed = [];
    $queue->names = ['a'];
    $queue->union = ['a' => 1];
    Queue::$shared = ['a'];
    Queue::push();
    self::assertCount(1, $queue->mixed);
    self::assertCount(2, $queue->names);
    self::assertArrayHasKey('b', $queue->union);
    self::assertCount(0, Queue::$shared);
    $mixed = $queue->mixed;
    $names = $queue->names;
    $union = $queue->union;
    $shared = Queue::$shared;
    assertType('non-empty-array<array-key, mixed>', $mixed);
    assertType('non-empty-array<array-key, string>', $names);
    assertType('array{b: int, ...<string, int>}', $union);
    assertType('array<array-key, mixed>', $shared);
  }
}
