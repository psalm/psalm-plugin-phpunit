<?php

// Functions in @covers can be fully qualified

namespace CoversTargets\FunctionsCoversCanFullyQualified;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
function helper(): int {
  return 1;
}

/**
 * @covers ::\CoversTargets\FunctionsCoversCanFullyQualified\helper
 * @covers \CoversTargets\FunctionsCoversCanFullyQualified\helper
 */
final class MyTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  public function testSomething(): void {}
}
