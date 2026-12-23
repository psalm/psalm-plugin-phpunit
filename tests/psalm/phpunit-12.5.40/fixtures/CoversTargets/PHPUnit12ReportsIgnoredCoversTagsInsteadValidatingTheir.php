<?php

// PHPUnit 12 reports ignored @covers tags instead of validating their targets

namespace CoversTargets\PHPUnit12ReportsIgnoredCoversTagsInsteadValidatingTheir;

use PHPUnit\Framework\TestCase;

/**
 * @covers \CoversTargets\PHPUnit12ReportsIgnoredCoversTagsInsteadValidatingTheir\Missing */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @covers docblock tag, use #[CoversClass], #[CoversMethod] or #[CoversFunction] instead"
final class MyTestCase extends TestCase {
  /**
   * @psalm-capabilities read-props
   * @covers ::nope */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @covers docblock tag, use #[CoversClass], #[CoversMethod] or #[CoversFunction] instead"
  public function testSomething(): void {}
}
