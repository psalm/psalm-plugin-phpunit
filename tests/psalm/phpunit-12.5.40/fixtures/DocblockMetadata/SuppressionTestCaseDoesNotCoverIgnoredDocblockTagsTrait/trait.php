<?php

namespace DocblockMetadata\SuppressionTestCaseDoesNotCoverIgnoredDocblockTagsTrait;

trait SharedTests {
  /**
   * @test */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @test docblock tag, use #[Test] instead"
  public function itWorks(): void {
    $this->assertTrue(true);
  }
}
