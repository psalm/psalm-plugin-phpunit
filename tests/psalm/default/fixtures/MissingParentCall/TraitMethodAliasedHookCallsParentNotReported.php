<?php

// A trait method aliased to a hook that calls the parent is not reported

namespace MissingParentCall\TraitMethodAliasedHookCallsParentNotReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

trait Initializer {
  protected function initialize(): void {
    parent::setUp();
  }
}

final class MyTestCase extends BaseTestCase {
  use Initializer {
    initialize as setUp;
  }
}
