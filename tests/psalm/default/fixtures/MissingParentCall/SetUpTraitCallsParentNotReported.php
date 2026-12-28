<?php

// A setUp from a trait that calls the parent is not reported

namespace MissingParentCall\SetUpTraitCallsParentNotReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

trait CallsParentSetUp {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

final class MyTestCase extends BaseTestCase {
  use CallsParentSetUp;
}
