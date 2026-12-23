<?php

// A suppression on a trait from another file applies

namespace MissingParentCall\SuppressionTraitAnotherFileApplies;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function tearDown(): void {
    parent::tearDown();
  }
}

final class MyTestCase extends BaseTestCase {
  use MyTrait;
}
