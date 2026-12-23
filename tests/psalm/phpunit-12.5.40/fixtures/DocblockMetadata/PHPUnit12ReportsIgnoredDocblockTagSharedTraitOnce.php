<?php

// PHPUnit 12 reports an ignored docblock tag of a shared trait once

namespace DocblockMetadata\PHPUnit12ReportsIgnoredDocblockTagSharedTraitOnce;

use PHPUnit\Framework\TestCase;

/**
 * @group shared */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @group docblock tag, use #[Group] instead"
trait SharedTests {
  public function testShared(): void {
    $this->assertTrue(true);
  }
}

final class FirstTestCase extends TestCase {
  use SharedTests;
}

final class SecondTestCase extends TestCase {
  use SharedTests;
}
