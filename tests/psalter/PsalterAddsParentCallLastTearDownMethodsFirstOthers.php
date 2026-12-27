<?php

// Psalter adds the parent call last in tear down methods and first in the others

namespace MissingParentCall\PsalterAddsParentCallLastTearDownMethodsFirstOthers;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }

  #[\Override]
  protected function tearDown(): void {
    parent::tearDown();
  }

  #[\Override]
  protected function assertPreConditions(): void {
    parent::assertPreConditions();
  }

  #[\Override]
  public static function tearDownAfterClass(): void {
    parent::tearDownAfterClass();
  }
}

final class StatementsTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    // Why
    echo 'setUp'; // trailing
  }

  #[\Override]
  protected function assertPreConditions(): void {
    echo 'assertPreConditions';
  }

  #[\Override]
  protected function tearDown(): void {
    // Why
    echo 'tearDown'; // trailing
    // end
  }

  #[\Override]
  public static function tearDownAfterClass(): void {
    echo 'tearDownAfterClass';
  }
}

final class EmptyTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
  }

  #[\Override]
  protected function tearDown(): void {}
}

final class SingleLineTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void { echo 'setUp'; }

  #[\Override]
  protected function tearDown(): void { echo 'tearDown'; }
}
