<?php

// A class suppression does not apply to a trait method from another file

namespace MissingParentCall\ClassSuppressionDoesNotApplyTraitMethodAnotherFile;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function tearDown(): void {
    parent::tearDown();
  }
}

/** @psalm-suppress MissingParentCall */ // error: UnusedPsalmSuppress "This suppression is never used"
final class MyTestCase extends BaseTestCase {
  use MyTrait;
}
