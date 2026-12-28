<?php

// Hooks that have no parent implementation to call are not reported

namespace MissingParentCall\HooksHaveNoParentImplementationCallNotReported;

use PHPUnit\Framework\TestCase;

final class DirectTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function setUp(): void {
  }

  /** @psalm-capabilities read-props */
  #[\Override]
  protected function tearDown(): void {
  }
}

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

final class InheritingTestCase extends BaseTestCase {
}
