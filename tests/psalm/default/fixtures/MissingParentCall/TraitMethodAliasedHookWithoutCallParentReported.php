<?php

// A trait method aliased to a hook without a call to the parent is reported

namespace MissingParentCall\TraitMethodAliasedHookWithoutCallParentReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

/** @psalm-immutable */
trait Initializer {
  /** @psalm-capabilities read-props */
  protected function initialize(): void { // error: MissingParentCall "Missing call to parent::setUp()"
  }
}

final class MyTestCase extends BaseTestCase {
  use Initializer {
    initialize as setUp;
  }
}
