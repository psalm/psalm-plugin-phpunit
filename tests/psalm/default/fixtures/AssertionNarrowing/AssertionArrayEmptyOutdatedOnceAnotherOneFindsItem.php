<?php

// An assertion that an array is empty is outdated once another one finds an item

namespace AssertionNarrowing\AssertionArrayEmptyOutdatedOnceAnotherOneFindsItem;

use PHPUnit\Framework\TestCase;

final class Queue {
  /** @var list<int> */
  public array $jobs = [];

  public static function push(): void {
    echo 'pushes to a queue';
  }
}

final class MyTestCase extends TestCase {
  public function testPush(Queue $queue): void {
    self::assertCount(0, $queue->jobs);
    Queue::push();
    self::assertCount(1, $queue->jobs);
    echo $queue->jobs[0];
  }
}
