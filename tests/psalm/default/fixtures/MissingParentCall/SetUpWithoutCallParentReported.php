<?php

// setUp without a call to the parent is reported

namespace MissingParentCall\SetUpWithoutCallParentReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

final class MyTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function setUp(): void { // error: MissingParentCall "Missing call to parent::setUp()"
  }
}
