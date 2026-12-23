<?php

// Docblock covers targets in another file are found when only the test file is analysed

namespace CoversTargets\DocblockCoversTargetsAnotherFileFoundOnlyTestFile;

use PHPUnit\Framework\TestCase;

/**
 * @coversDefaultClass \CoversTargets\DocblockCoversTargetsAnotherFileFoundOnlyTestFile\External
 */
final class MyTestCase extends TestCase {
  /**
   * @covers ::run
   * @covers \CoversTargets\DocblockCoversTargetsAnotherFileFoundOnlyTestFile\External::run
   * @psalm-capabilities read-props
   */
  public function testSomething(): void {}
}
