<?php

// Intersection mocks are not reported as unused with dead code detection

namespace IntersectionMocks\IntersectionMocksNotReportedUnusedDeadCodeDetection;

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
  public function testMock(): void {
    $mock = $this->createMockForIntersectionOfInterfaces([Clock::class, Logger::class]);
    $mock->log('tick');
    $this->assertSame(1, $mock->now());
  }
}
