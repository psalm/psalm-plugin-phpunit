<?php

// assertPreConditions and assertPostConditions without a call to the parent are reported

namespace MissingParentCall\AssertPreConditionsAssertPostConditionsWithoutCall;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function assertPreConditions(): void {
    parent::assertPreConditions();
  }

  #[\Override]
  protected function assertPostConditions(): void {
    parent::assertPostConditions();
  }
}

final class MyTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  // error: MissingParentCall "Missing call to parent::assertPreConditions()"
  protected function assertPreConditions(): void {
  }

  /** @psalm-capabilities read-props */
  #[\Override]
  // error: MissingParentCall "Missing call to parent::assertPostConditions()"
  protected function assertPostConditions(): void {
  }
}

final class DirectTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function assertPreConditions(): void {
  }
}

final class CallingTestCase extends BaseTestCase {
  #[\Override]
  protected function assertPreConditions(): void {
    parent::assertPreConditions();
  }

  #[\Override]
  protected function assertPostConditions(): void {
    parent::assertPostConditions();
  }
}
