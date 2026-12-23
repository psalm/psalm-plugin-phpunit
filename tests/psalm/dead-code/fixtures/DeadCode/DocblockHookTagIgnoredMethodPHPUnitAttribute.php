<?php

// A docblock hook tag is ignored on a method that has a PHPUnit attribute

namespace DeadCode\DocblockHookTagIgnoredMethodPHPUnitAttribute;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Group;

final class MyTestCase extends TestCase {
  /**
   * @before
   */
  #[Group('hooks')]
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\DocblockHookTagIgnoredMethodPHPUnitAttribute\MyTestCase::prepare"
  public function prepare(): void {
    $this->assertTrue(true);
  }

  public function testSomething(): void {
    $this->assertTrue(true);
  }
}
