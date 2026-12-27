<?php

// A method with a hook docblock tag is unused

namespace DeadCode\MethodHookDocblockTagUnused;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @before */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @before docblock tag, use #[Before] instead"
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\MethodHookDocblockTagUnused\MyTestCase::prepare"
  public function prepare(): void {
    $this->assertTrue(true);
  }

  public function testSomething(): void {
    $this->assertTrue(true);
  }
}
