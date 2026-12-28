<?php

// An assertion on the number of items of a variable captured by reference does not limit them after the next call

namespace AssertionNarrowing\AssertionCountVariableCapturedReferenceOutdatedAfterCall;

use PHPUnit\Framework\TestCase;

final class Dispatcher {
  /** @var list<string> */
  public array $events = [];

  /** @var list<callable(string): void> */
  private array $listeners = [];

  /** @param callable(string): void $listener */
  public function listen(callable $listener): void {
    $this->listeners[] = $listener;
  }

  public function dispatch(string $event): void {
    $this->events[] = $event;
    foreach ($this->listeners as $listener) {
      $listener($event);
    }
  }
}

final class DispatcherTest extends TestCase {
  public function testVariable(): void {
    $dispatcher = new Dispatcher();
    $seen = [];
    $dispatcher->listen(static function (string $event) use (&$seen): void {
      $seen[] = $event;
    });
    self::assertCount(0, $seen);
    $dispatcher->dispatch('a');
    self::assertSame(['a'], $seen);
  }

  public function testOffset(): void {
    $dispatcher = new Dispatcher();
    $seen = ['events' => []];
    $dispatcher->listen(static function (string $event) use (&$seen): void {
      $seen['events'][] = $event;
    });
    self::assertCount(0, $seen['events']);
    $dispatcher->dispatch('a');
    self::assertSame(['a'], $seen['events']);
  }
}
