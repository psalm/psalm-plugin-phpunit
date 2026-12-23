<?php

// A hook docblock tag of a method of a trait used by the test case is used by PHPUnit 11

namespace DeadCode\HookDocblockTagMethodTraitUsedTestCaseUsedPHPUnit11;

use PHPUnit\Framework\TestCase;

trait Prepares {
  /**
   * @before
   */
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
