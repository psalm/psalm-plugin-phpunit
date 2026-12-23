<?php

// A method with a hook docblock tag is unused on PHPUnit 12

namespace DeadCode\MethodHookDocblockTagUnusedPHPUnit12;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @before */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @before docblock tag, use #[Before] instead"
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\MethodHookDocblockTagUnusedPHPUnit12\MyTestCase::prepare"
  public function prepare(): void {
    $this->assertTrue(true);
  }

  public function testSomething(): void {
    $this->assertTrue(true);
  }
}
