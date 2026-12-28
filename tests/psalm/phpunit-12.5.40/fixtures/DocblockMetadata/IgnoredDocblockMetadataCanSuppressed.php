<?php

// Ignored docblock metadata can be suppressed

namespace DocblockMetadata\IgnoredDocblockMetadataCanSuppressed;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @test
   * @psalm-suppress IgnoredDocblockMetadata
   */
  public function itWorks(): void {
    $this->assertTrue(true);
  }
}
