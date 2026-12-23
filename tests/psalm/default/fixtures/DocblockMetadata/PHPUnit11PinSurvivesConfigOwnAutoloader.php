<?php

// PHPUnit 11 pin survives a config with its own autoloader

namespace DocblockMetadata\PHPUnit11PinSurvivesConfigOwnAutoloader;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @test
   */
  public function itWorks(): void {
    $this->assertTrue(true);
  }
}
