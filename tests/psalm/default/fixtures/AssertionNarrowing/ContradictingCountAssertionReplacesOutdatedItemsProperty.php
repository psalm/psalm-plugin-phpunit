<?php

// A contradicting count assertion replaces the outdated items of a property

namespace AssertionNarrowing\ContradictingCountAssertionReplacesOutdatedItemsProperty;

use PHPUnit\Framework\TestCase;

final class Queue {
  /** @var list<string> */
  public array $jobs = [];
}

final class Worker {
  public function __construct(private readonly Queue $queue) {}

  public function run(): void {
    array_pop($this->queue->jobs);
  }
}

final class WorkerTest extends TestCase {
  public function testFewerItems(): void {
    $queue = new Queue();
    $worker = new Worker($queue);
    $queue->jobs = ['a', 'b'];
    $worker->run();
    self::assertCount(1, $queue->jobs);
    self::assertSame(['a'], $queue->jobs);
    $worker->run();
    self::assertCount(0, $queue->jobs);
    self::assertSame([], $queue->jobs);
  }
}
