<?php

// Methods with a hook attribute are used by PHPUnit

namespace DeadCode\MethodsHookAttributeUsedPHPUnit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\PostCondition;
use PHPUnit\Framework\Attributes\PreCondition;

final class MyTestCase extends TestCase {
  #[BeforeClass]
  public static function prepareClass(): void {
    self::assertTrue(true);
  }

  #[AfterClass]
  public static function cleanUpClass(): void {
    self::assertTrue(true);
  }

  #[Before]
  public function prepare(): void {
    $this->assertTrue(true);
  }

  #[After]
  protected function cleanUp(): void {
    $this->assertTrue(true);
  }

  #[PreCondition]
  public function checkBefore(): void {
    $this->assertTrue(true);
  }

  #[PostCondition]
  public function checkAfter(): void {
    $this->assertTrue(true);
  }

  public function testSomething(): void {
    $this->assertTrue(true);
  }
}
