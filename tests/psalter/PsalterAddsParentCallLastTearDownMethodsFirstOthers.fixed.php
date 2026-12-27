<?php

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
    parent::setUp();
    // Why
    echo 'setUp'; // trailing
  }

  #[\Override]
  protected function assertPreConditions(): void {
    parent::assertPreConditions();
    echo 'assertPreConditions';
  }

  #[\Override]
  protected function tearDown(): void {
    // Why
    echo 'tearDown'; // trailing
    // end
    parent::tearDown();
  }

  #[\Override]
  public static function tearDownAfterClass(): void {
    echo 'tearDownAfterClass';
    parent::tearDownAfterClass();
  }
}

final class EmptyTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }

  #[\Override]
  protected function tearDown(): void { parent::tearDown(); }
}

final class SingleLineTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void { parent::setUp(); echo 'setUp'; }

  #[\Override]
  protected function tearDown(): void { echo 'tearDown'; parent::tearDown(); }
}
