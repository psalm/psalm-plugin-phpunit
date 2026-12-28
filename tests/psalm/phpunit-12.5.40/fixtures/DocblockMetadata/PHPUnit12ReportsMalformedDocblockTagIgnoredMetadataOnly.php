<?php

// PHPUnit 12 reports a malformed docblock tag as ignored metadata only

namespace DocblockMetadata\PHPUnit12ReportsMalformedDocblockTagIgnoredMetadataOnly;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @group */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @group docblock tag, use #[Group] instead"
  public function testSomething(): void {
    $this->expectNotToPerformAssertions();
  }
}
