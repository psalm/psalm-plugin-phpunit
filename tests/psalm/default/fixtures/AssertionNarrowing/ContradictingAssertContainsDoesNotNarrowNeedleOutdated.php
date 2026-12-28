<?php

// A contradicting assertContains does not narrow the needle to the outdated items

namespace AssertionNarrowing\ContradictingAssertContainsDoesNotNarrowNeedleOutdated;

use PHPUnit\Framework\TestCase;

final class Queue {
  public string $last = '';
  /** @var list<string> */
  public array $names = [];
  /** @var array<string, list<string>> */
  public array $byUser = [];
  /** @var array<string, int> */
  public array $sizes = [];
}

final class Worker {
  public function __construct(private readonly Queue $queue) {}

  public function run(): void {
    $this->queue->names = ['a', 'b'];
    $this->queue->byUser = ['x' => ['a', 'b']];
    $this->queue->sizes = ['a' => 1, 'b' => 2];
  }
}

final class MyTestCase extends TestCase {
  public function testProperty(Queue $queue): void {
    $worker = new Worker($queue);
    $queue->last = 'b';
    $queue->names = ['a'];
    $worker->run();
    self::assertContains($queue->last, $queue->names);
    self::show($queue->last);
    echo $queue->names[1];
  }

  public function testOffset(Queue $queue): void {
    $worker = new Worker($queue);
    $queue->last = 'b';
    $queue->byUser = ['x' => ['a']];
    $worker->run();
    self::assertContains($queue->last, $queue->byUser['x']);
    self::show($queue->last);
  }

  public function testComputed(Queue $queue): void {
    $worker = new Worker($queue);
    $queue->last = 'b';
    $queue->sizes = ['a' => 1];
    $worker->run();
    self::assertContains($queue->last, \array_keys($queue->sizes));
    self::show($queue->last);
  }

  /** @param 'b' $name */
  private static function show(string $name): void {
    echo $name;
  }
}
