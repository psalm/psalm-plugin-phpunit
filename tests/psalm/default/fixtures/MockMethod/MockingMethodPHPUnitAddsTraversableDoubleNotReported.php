<?php

// Mocking a method PHPUnit adds to a Traversable double is not reported

namespace MockMethod\MockingMethodPHPUnitAddsTraversableDoubleNotReported;

use PHPUnit\Framework\TestCase;

/**
 * @psalm-mutable
 * @extends \Traversable<int, int>
 */
interface Numbers extends \Traversable {}

/**
 * @psalm-mutable
 * @extends \IteratorAggregate<int, string>
 */
interface Letters extends \IteratorAggregate {}

final class MyTestCase extends TestCase {
  public function testTraversable(): void {
    $traversable = $this->createMock(\Traversable::class);
    $traversable->method('current')->willReturn(1);
    // error: UndefinedMethod "Trying to mock an undefined method Traversable::nope()"
    $traversable->method('nope')->willReturn(1);
  }

  public function testDerivedInterface(): void {
    $numbers = $this->createStub(Numbers::class);
    $numbers->method('current')->willReturn(1);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingMethodPHPUnitAddsTraversableDoubleNotReported\Numbers::nope()"
    $numbers->method('nope')->willReturn(1);
  }

  public function testAggregate(): void {
    $letters = $this->createStub(Letters::class);
    $letters->method('getIterator')->willReturn(new \ArrayIterator([]));
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingMethodPHPUnitAddsTraversableDoubleNotReported\Letters::current()"
    $letters->method('current')->willReturn(1);
  }
}
