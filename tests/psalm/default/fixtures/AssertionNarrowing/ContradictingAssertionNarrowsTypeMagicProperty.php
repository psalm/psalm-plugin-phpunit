<?php

// A contradicting assertion narrows the type of a magic property

namespace AssertionNarrowing\ContradictingAssertionNarrowsTypeMagicProperty;

use PHPUnit\Framework\TestCase;

/** @property list<int> $jobs */
final class Queue {
  /** @return list<int> */
  public function __get(string $name): array {
    return [\strlen($name)];
  }

  /** @param list<int> $value */
  public function __set(string $name, array $value): void {
    echo $name, \count($value);
  }

  public static function push(): void {
    echo 'pushes to a queue';
  }
}

final class MyTestCase extends TestCase {
  public function testPush(Queue $queue): void {
    self::assertCount(1, $queue->jobs);
    Queue::push();
    self::assertCount(2, $queue->jobs);
    echo $queue->jobs[1];
  }
}
