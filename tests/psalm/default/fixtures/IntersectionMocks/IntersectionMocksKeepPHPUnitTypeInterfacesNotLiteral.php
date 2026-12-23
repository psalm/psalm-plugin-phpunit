<?php

// Intersection mocks keep the PHPUnit type when the interfaces are not a literal list

namespace IntersectionMocks\IntersectionMocksKeepPHPUnitTypeInterfacesNotLiteral;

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
  /** @param list<class-string> $interfaces */
  public function testOpenList(array $interfaces): void {
    // error: UndefinedInterfaceMethod "Method PHPUnit\Framework\MockObject\MockObject::now does not exist"
    $this->createMockForIntersectionOfInterfaces($interfaces)->now();
  }

  public function testSingleInterface(): void {
    // error: UndefinedInterfaceMethod "Method PHPUnit\Framework\MockObject\MockObject::now does not exist"
    $this->createMockForIntersectionOfInterfaces([Clock::class])->now();
  }

  public function testDuplicateInterface(): void {
    // error: UndefinedInterfaceMethod "Method PHPUnit\Framework\MockObject\MockObject::now does not exist"
    $this->createMockForIntersectionOfInterfaces([Clock::class, Clock::class])->now();
  }

  public function testSpread(): void {
    // error: UndefinedInterfaceMethod "Method PHPUnit\Framework\MockObject\Stub::now does not exist"
    $this->createStubForIntersectionOfInterfaces(...[[Clock::class, Logger::class]])->now();
  }

  public function testFirstClassCallable(): void {
    $factory = $this->createMockForIntersectionOfInterfaces(...);
    // error: UndefinedInterfaceMethod "Method PHPUnit\Framework\MockObject\MockObject::now does not exist"
    $factory([Clock::class, Logger::class])->now();
  }

  public function testEitherInterface(bool $clock): void {
    // error: UndefinedInterfaceMethod "Method PHPUnit\Framework\MockObject\MockObject::now does not exist"
    $this->createMockForIntersectionOfInterfaces([$clock ? Clock::class : Logger::class, Logger::class])->now();
  }
}
