<?php

// Docblocks of traits and parent classes are read with the default class of the test case that runs them

namespace CoversTargets\DocblocksTraitsParentClassesReadDefaultClassTestCase;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
final class Subject {
  /** @psalm-pure */
  public function run(): int {
    return 1;
  }
}

/** @psalm-pure */
final class Other {
}

/**
 * @coversDefaultClass \CoversTargets\DocblocksTraitsParentClassesReadDefaultClassTestCase\Subject
 * @psalm-pure
 */
trait SubjectDefault {
}

/**
 * @coversDefaultClass \CoversTargets\DocblocksTraitsParentClassesReadDefaultClassTestCase\Missing
 * @psalm-pure
 */
trait MissingDefault {
}

final class TraitTestCase extends TestCase {
  use SubjectDefault;

  /**
   * @covers ::run
   * @psalm-capabilities read-props
   */
  public function testSomething(): void {}
}

/**
 * @coversDefaultClass \CoversTargets\DocblocksTraitsParentClassesReadDefaultClassTestCase\Subject
 */
final class OverridingTestCase extends TestCase {
  use MissingDefault;

  /**
   * @covers ::run
   * @psalm-capabilities read-props
   */
  public function testSomething(): void {}
}

abstract class BaseTestCase extends TestCase {
  /**
   * @psalm-capabilities read-props
   * @covers ::run */ // error: UndefinedMethod "@covers target CoversTargets\DocblocksTraitsParentClassesReadDefaultClassTestCase\Other::run is not defined"
  public function testInherited(): void {}
}

/**
 * @coversDefaultClass \CoversTargets\DocblocksTraitsParentClassesReadDefaultClassTestCase\Subject
 */
final class SubjectTestCase extends BaseTestCase {
}

/**
 * @coversDefaultClass \CoversTargets\DocblocksTraitsParentClassesReadDefaultClassTestCase\Other
 */
final class OtherTestCase extends BaseTestCase {
}
