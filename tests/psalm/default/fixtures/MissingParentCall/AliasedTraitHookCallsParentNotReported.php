<?php

// A hook that calls the parent through an aliased trait method is not reported

namespace MissingParentCall\AliasedTraitHookCallsParentNotReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

trait UsesDatabase {
  protected function setUp(): void {
    parent::setUp();
  }
}

final class MyTestCase extends BaseTestCase {
  use UsesDatabase {
    setUp as setUpDatabase;
  }

  #[\Override]
  protected function setUp(): void {
    $this->setUpDatabase();
  }
}
