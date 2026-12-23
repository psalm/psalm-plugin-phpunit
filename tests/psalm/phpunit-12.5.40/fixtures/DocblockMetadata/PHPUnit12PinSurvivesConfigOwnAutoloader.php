<?php

// PHPUnit 12 pin survives a config with its own autoloader

namespace DocblockMetadata\PHPUnit12PinSurvivesConfigOwnAutoloader;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @test */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @test docblock tag, use #[Test] instead"
  public function itWorks(): void {
    $this->assertTrue(true);
  }
}
