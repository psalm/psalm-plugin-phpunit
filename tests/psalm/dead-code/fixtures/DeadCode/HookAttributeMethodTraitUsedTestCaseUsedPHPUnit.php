<?php

// A hook attribute of a method of a trait used by the test case is used by PHPUnit

namespace DeadCode\HookAttributeMethodTraitUsedTestCaseUsedPHPUnit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\BeforeClass;

trait Prepares {
  #[BeforeClass]
  public static function prepareClass(): void {
    self::assertTrue(true);
  }

  #[Before]
  public function prepare(): void {
    $this->assertTrue(true);
  }
}

final class MyTestCase extends TestCase {
  use Prepares;

  public function testSomething(): void {
    $this->assertTrue(true);
  }
}
