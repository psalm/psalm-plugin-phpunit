<?php

// A non-static #[BeforeClass] method is not run by PHPUnit

namespace DeadCode\NonStaticBeforeClassMethodNotRunPHPUnit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\BeforeClass;

final class MyTestCase extends TestCase {
  #[BeforeClass]
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\NonStaticBeforeClassMethodNotRunPHPUnit\MyTestCase::prepareClass"
  public function prepareClass(): void {
    $this->assertTrue(true);
  }

  public function testSomething(): void {
    $this->assertTrue(true);
  }
}
