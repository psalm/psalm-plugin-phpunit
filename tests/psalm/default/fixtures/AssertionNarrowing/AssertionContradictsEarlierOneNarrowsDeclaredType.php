<?php

// An assertion that contradicts an earlier one narrows the declared type of the property

namespace AssertionNarrowing\AssertionContradictsEarlierOneNarrowsDeclaredType;

use PHPUnit\Framework\TestCase;

final class Queue {
  /** @var list<int> */
  public array $jobs = [1];

  public static ?Queue $current = null;

  public static function pushToCurrent(): void {
    if (self::$current !== null) {
      self::$current->jobs[] = 2;
    }
  }
}

final class MyTestCase extends TestCase {
  public function testStaleCount(Queue $queue): void {
    $this->assertCount(1, $queue->jobs);
    Queue::pushToCurrent();
    $this->assertCount(2, $queue->jobs);
    $this->assertSame(2, $queue->jobs[1]);
  }
}
