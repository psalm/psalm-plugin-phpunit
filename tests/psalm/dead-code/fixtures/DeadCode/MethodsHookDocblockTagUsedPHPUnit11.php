<?php

// Methods with a hook docblock tag are used by PHPUnit 11

namespace DeadCode\MethodsHookDocblockTagUsedPHPUnit11;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @beforeClass
   */
  public static function prepareClass(): void {
    self::assertTrue(true);
  }

  /**
   * @afterClass
   */
  public static function cleanUpClass(): void {
    self::assertTrue(true);
  }

  /**
   * @before
   */
  public function prepare(): void {
    $this->assertTrue(true);
  }

  /**
   * @after
   */
  protected function cleanUp(): void {
    $this->assertTrue(true);
  }

  /**
   * @preCondition
   */
  public function checkBefore(): void {
    $this->assertTrue(true);
  }

  /**
   * @postCondition
   */
  public function checkAfter(): void {
    $this->assertTrue(true);
  }

  public function testSomething(): void {
    $this->assertTrue(true);
  }
}
