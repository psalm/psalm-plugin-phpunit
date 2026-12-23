<?php

// Intersection stubs have the type of every listed interface

namespace IntersectionMocks\IntersectionStubsHaveTypeEveryListedInterface;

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
function useLogger(Logger $logger): void {
  $logger->log('tick');
}

final class MyTestCase extends TestCase {
  public function testStub(): void {
    $stub = self::createStubForIntersectionOfInterfaces([Clock::class, Logger::class]);
    $stub->method('now')->willReturn(1);
    $stub->log('tick');
    $this->assertSame(1, $stub->now());
    useLogger($stub);
  }

  public function testStaticStub(): void {
    $stub = static::createStubForIntersectionOfInterfaces([Clock::class, Logger::class]);
    $this->assertSame(0, $stub->now());
  }

  public function testInstanceStub(): void {
    $stub = $this->createStubForIntersectionOfInterfaces(interfaces: [Clock::class, Logger::class]);
    $stub->log('tick');
  }
}
