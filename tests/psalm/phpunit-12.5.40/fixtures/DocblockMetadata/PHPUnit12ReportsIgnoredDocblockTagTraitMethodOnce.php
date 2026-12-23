<?php

// PHPUnit 12 reports an ignored docblock tag of a trait method once

namespace DocblockMetadata\PHPUnit12ReportsIgnoredDocblockTagTraitMethodOnce;

use PHPUnit\Framework\TestCase;

trait SharedTests {
  /**
   * @test */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @test docblock tag, use #[Test] instead"
  public function itWorks(): void {
    $this->assertTrue(true);
  }
}

final class FirstTestCase extends TestCase {
  use SharedTests;
}

final class SecondTestCase extends TestCase {
  use SharedTests;
}
