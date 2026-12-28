<?php

// MissingParentCall can be suppressed on the trait

namespace MissingParentCall\MissingParentCallCanSuppressedTrait;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function tearDown(): void {
    parent::tearDown();
  }
}

/**
 * @psalm-suppress MissingParentCall
 * @psalm-immutable
 */
trait NoParentTearDown {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function tearDown(): void {
  }
}

final class MyTestCase extends BaseTestCase {
  use NoParentTearDown;
}
