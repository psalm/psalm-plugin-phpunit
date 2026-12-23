<?php

// Docblock covers targets are not marked as used

namespace CoversTargets\DocblockCoversTargetsNotMarkedUsed;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
// error: UnusedClass "Class CoversTargets\DocblockCoversTargetsNotMarkedUsed\Subject is never used"
final class Subject {
  /** @psalm-pure */
  public function run(): int {
    return 1;
  }
}

/**
 * @covers \CoversTargets\DocblockCoversTargetsNotMarkedUsed\Subject::run
 */
final class MyTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  public function testSomething(): void {}
}
