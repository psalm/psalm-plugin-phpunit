<?php

// PHPUnit 13 reports ignored docblock tags

namespace DocblockMetadata\PHPUnit13ReportsIgnoredDocblockTags;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @group slow */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @group docblock tag, use #[Group] instead"
  public function testSlow(): void {
    $this->assertTrue(true);
  }
}
