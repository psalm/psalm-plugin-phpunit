<?php

// PHPUnit 12 reports docblock tags on a method that also has a PHPUnit attribute

namespace DocblockMetadata\PHPUnit12ReportsDocblockTagsMethodAlsoPHPUnitAttribute;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class MyTestCase extends TestCase {
  /**
   * @group slow */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @group docblock tag, use #[Group] instead"
  #[Test]
  public function itWorks(): void {
    $this->assertTrue(true);
  }
}
