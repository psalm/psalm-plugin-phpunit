<?php

// Intersection mocks have the type of every listed interface

namespace IntersectionMocks\IntersectionMocksHaveTypeEveryListedInterface;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Clock {
  /** @psalm-impure */
  public function now(): int;
}

/** @psalm-mutable */
interface Logger {
  /** @psalm-impure */
  public function log(string $message): void;
}

/** @psalm-impure */
function useClock(Clock $clock): int {
  return $clock->now();
}

final class MyTestCase extends TestCase {
  public function testMock(): void {
    $mock = $this->createMockForIntersectionOfInterfaces([Clock::class, Logger::class]);
    $mock->method('now')->willReturn(1);
    $mock->expects($this->once())->method('log');
    $mock->log('tick');
    $this->assertSame(1, $mock->now());
    $this->assertSame(1, useClock($mock));
  }
}
