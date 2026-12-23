<?php

// Test method are never marked as unused

namespace DeadCode\TestMethodNeverMarkedUnused;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }

  /**
   * @test
   */
  public function somethingElse(int $int): void {
    $this->assertSame(1, $int);
  }

  #[Attributes\Test]
  public function somethingElseWithAttribute(int $int): void {
    $this->assertSame(1, $int);
  }
}
