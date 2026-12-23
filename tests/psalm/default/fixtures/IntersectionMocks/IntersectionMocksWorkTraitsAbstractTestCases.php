<?php

// Intersection mocks work in traits and abstract test cases

namespace IntersectionMocks\IntersectionMocksWorkTraitsAbstractTestCases;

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

trait MocksClock {
  public function mockClock(): int {
    $mock = $this->createMockForIntersectionOfInterfaces([Clock::class, Logger::class]);
    $mock->log('tick');
    return $mock->now();
  }
}

abstract class BaseTestCase extends TestCase {
  protected static function stubClock(): int {
    return self::createStubForIntersectionOfInterfaces([Clock::class, Logger::class])->now();
  }
}

final class MyTestCase extends BaseTestCase {
  use MocksClock;

  public function testTraitAndParent(): void {
    $this->assertSame(1, $this->mockClock());
    $this->assertSame(1, self::stubClock());
  }
}
