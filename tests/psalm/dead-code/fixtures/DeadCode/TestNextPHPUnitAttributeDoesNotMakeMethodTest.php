<?php

// @test next to a PHPUnit attribute does not make a method a test

namespace DeadCode\TestNextPHPUnitAttributeDoesNotMakeMethodTest;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Group;

final class MyTestCase extends TestCase
{
  /**
   * @test
   */
  #[Group('money')]
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\TestNextPHPUnitAttributeDoesNotMakeMethodTest\MyTestCase::centsAreCounted"
  public function centsAreCounted(): void {
    $this->assertSame(100, 50 + 50);
  }
}
