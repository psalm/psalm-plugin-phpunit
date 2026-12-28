<?php

// Covers targets can be suppressed

namespace CoversTargets\CoversTargetsCanSuppressed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\CoversMethod;

/** @psalm-pure */
final class Subject {
}

/**
 * @psalm-suppress UndefinedMethod
 */
#[CoversMethod(Subject::class, 'nope')]
final class MyTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  public function testSomething(): void {}
}

/**
 * @psalm-suppress UndefinedFunction
 */
#[CoversFunction('CoversTargets\CoversTargetsCanSuppressed\missing')]
final class OtherTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  public function testSomething(): void {}
}
