<?php

// An assertion on the number of items of a property does not limit them after the next call

namespace AssertionNarrowing\AssertionCountPropertyOutdatedAfterCall;

use PHPUnit\Framework\TestCase;

final class Dispatcher {
  /** @var list<string> */
  public array $events = [];

  /** @var list<string> */
  public static array $log = [];

  /** @var array{last?: string} */
  public array $state = [];

  public function dispatch(string $event): void {
    $this->events[] = $event;
    self::$log[] = $event;
    $this->state = ['last' => $event];
  }
}

final class Worker {
  public function __construct(private readonly Dispatcher $dispatcher) {}

  public function handle(string $message): void {
    $this->dispatcher->dispatch($message);
  }
}

final class WorkerTest extends TestCase {
  public function testCopy(): void {
    $dispatcher = new Dispatcher();
    $worker = new Worker($dispatcher);
    $worker->handle('a');
    self::assertCount(1, $dispatcher->events);
    $worker->handle('b');
    $events = $dispatcher->events;
    self::assertCount(2, $events);
    self::assertSame('b', $events[1]);
  }

  public function testRead(Dispatcher $dispatcher, Worker $worker): void {
    self::assertCount(0, $dispatcher->events);
    $worker->handle('a');
    self::assertSame('a', $dispatcher->events[0]);
  }

  public function testEmpty(Dispatcher $dispatcher, Worker $worker): void {
    self::assertEmpty($dispatcher->events); // error: UnspecificEmptyAssertion "Use assertCount(0, ...) instead of assertEmpty()"
    $worker->handle('a');
    self::assertSame(['a'], $dispatcher->events);
  }

  public function testStatic(Worker $worker): void {
    self::assertCount(0, Dispatcher::$log);
    $worker->handle('a');
    self::assertSame(['a'], Dispatcher::$log);
  }

  public function testMissingKey(Dispatcher $dispatcher, Worker $worker): void {
    self::assertArrayNotHasKey('last', $dispatcher->state);
    $worker->handle('a');
    self::assertSame(['last' => 'a'], $dispatcher->state);
  }
}
