<?php

// @coversDefaultClass and @usesDefaultClass are validated and used for targets starting with ::

namespace CoversTargets\CoversDefaultClassUsesDefaultClassValidatedUsedTargets;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
final class Subject {
  /** @psalm-pure */
  public function run(): int {
    return 1;
  }
}

/**
 * @coversDefaultClass \CoversTargets\CoversDefaultClassUsesDefaultClassValidatedUsedTargets\Subject
 * @usesDefaultClass \CoversTargets\CoversDefaultClassUsesDefaultClassValidatedUsedTargets\Missing */ // error: UndefinedClass "@usesDefaultClass target CoversTargets\CoversDefaultClassUsesDefaultClassValidatedUsedTargets\Missing does not exist"
final class MyTestCase extends TestCase {
  /**
   * @covers ::run
   * @covers ::run()
   * @uses ::run
   * @psalm-capabilities read-props
   * @covers ::nope */ // error: UndefinedMethod "@covers target CoversTargets\CoversDefaultClassUsesDefaultClassValidatedUsedTargets\Subject::nope is not defined"
  public function testSomething(): void {}
}

/**
 * @coversDefaultClass \CoversTargets\CoversDefaultClassUsesDefaultClassValidatedUsedTargets\Typo */ // error: UndefinedClass "@coversDefaultClass target CoversTargets\CoversDefaultClassUsesDefaultClassValidatedUsedTargets\Typo does not exist"
final class OtherTestCase extends TestCase {
  /**
   * @covers ::run
   * @psalm-capabilities read-props
   */
  public function testSomething(): void {}
}
