<?php

// Intersection mocks and stubs report methods that no listed interface declares

namespace IntersectionMocks\IntersectionMocksStubsReportMethodsNoListedInterface;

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
  public function testUnknownMethods(): void {
    $mock = $this->createMockForIntersectionOfInterfaces([Clock::class, Logger::class]);
    $stub = $this->createStubForIntersectionOfInterfaces([Clock::class, Logger::class]);
    // error: UndefinedInterfaceMethod "Method (IntersectionMocks\IntersectionMocksStubsReportMethodsNoListedInterface\Clock&IntersectionMocks\IntersectionMocksStubsReportMethodsNoListedInterface\Logger&PHPUnit\Framework\MockObject\MockObject)::nope does not exist"
    $mock->nope();
    // error: UndefinedInterfaceMethod "Method (IntersectionMocks\IntersectionMocksStubsReportMethodsNoListedInterface\Clock&IntersectionMocks\IntersectionMocksStubsReportMethodsNoListedInterface\Logger&PHPUnit\Framework\MockObject\Stub)::expects does not exist"
    $stub->expects($this->once());
  }
}
