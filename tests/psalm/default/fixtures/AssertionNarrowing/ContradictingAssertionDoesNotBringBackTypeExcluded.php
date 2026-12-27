<?php

// A contradicting assertion does not bring back a type excluded before

namespace AssertionNarrowing\ContradictingAssertionDoesNotBringBackTypeExcluded;

use PHPUnit\Framework\TestCase;

final class Queue {
  /** @var list<int>|false|null */
  public array|false|null $jobs = null;
  /** @var array<string, list<int>|null> */
  public array $byName = [];
  public int|string $id = 1;

  public static function push(): void {
    echo 'pushes to a queue';
  }
}

final class MyTestCase extends TestCase {
  public function testPush(Queue $queue): void {
    self::assertIsArray($queue->jobs);
    self::assertCount(1, $queue->jobs);
    Queue::push();
    self::assertCount(2, $queue->jobs);
    echo $queue->jobs[1];
  }

  public function testItem(Queue $queue): void {
    self::assertArrayHasKey('a', $queue->byName);
    self::assertNotNull($queue->byName['a']);
    self::assertCount(1, $queue->byName['a']);
    Queue::push();
    self::assertCount(2, $queue->byName['a']);
    echo $queue->byName['a'][0];
  }

  public function testUnion(Queue $queue): void {
    self::assertIsInt($queue->id);
    self::assertGreaterThan(5, $queue->id);
    Queue::push();
    self::assertLessThan(3, $queue->id);
    echo \abs($queue->id);
  }
}
