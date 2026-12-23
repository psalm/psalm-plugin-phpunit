<?php

// Docblock targets are ignored when PHPUnit attributes are present

namespace CoversTargets\DocblockTargetsIgnoredPHPUnitAttributesPresent;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/** @psalm-pure */
final class Subject {
}

/**
 * @covers \CoversTargets\DocblockTargetsIgnoredPHPUnitAttributesPresent\Typo
 */
#[CoversClass(Subject::class)]
final class MyTestCase extends TestCase {
  /**
   * @covers ::nope
   * @psalm-capabilities read-props
   */
  #[Test]
  public function something(): void {}
}
