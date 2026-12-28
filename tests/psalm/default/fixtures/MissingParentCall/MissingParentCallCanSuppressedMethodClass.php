<?php

// MissingParentCall can be suppressed on the method and on the class

namespace MissingParentCall\MissingParentCallCanSuppressedMethodClass;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function tearDown(): void {
    parent::tearDown();
  }
}

final class MethodSuppressedTestCase extends BaseTestCase {
  /**
   * @psalm-suppress MissingParentCall
   * @psalm-capabilities read-props
   */
  #[\Override]
  protected function tearDown(): void {
  }
}

/** @psalm-suppress MissingParentCall */
final class ClassSuppressedTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function tearDown(): void {
  }
}
