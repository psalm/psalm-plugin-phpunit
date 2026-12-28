<?php

// Intersection mock interfaces can be listed in a variable and number more than two

namespace IntersectionMocks\IntersectionMockInterfacesCanListedVariableNumberMore;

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

final class MyTestCase extends TestCase {
  public function testVariable(): void {
    $interfaces = [Clock::class, Logger::class];
    $mock = $this->createMockForIntersectionOfInterfaces($interfaces);
    $mock->log('tick');
    $this->assertSame(1, $mock->now());
  }

  public function testThreeInterfaces(): void {
    $mock = $this->createMockForIntersectionOfInterfaces([Clock::class, Logger::class, \Countable::class]);
    $this->assertSame(1, $mock->now());
    $this->assertSame(2, $mock->count());
    $mock->log('tick');
  }
}
