<?php

namespace DocblockMetadata\SuppressionTraitCoversIgnoredDocblockTagsMethods;

/**
 * @psalm-suppress IgnoredDocblockMetadata
 */
trait SharedTests {
  /**
   * @test
   */
  public function itWorks(): void {
    $this->assertTrue(true);
  }
}
