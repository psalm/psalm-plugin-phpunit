<?php

// Suppressions of the class that declares an inherited test method apply to its covers targets

namespace CoversTargets\SuppressionsClassDeclaresInheritedTestMethodApplyCovers;

use PHPUnit\Framework\TestCase;

/**
 * @psalm-suppress UndefinedFunction
 */
abstract class BaseTestCase extends TestCase {
  /**
   * @covers ::missing
   * @psalm-capabilities read-props
   */
  public function testInherited(): void {}
}

final class ConcreteTestCase extends BaseTestCase {
}
