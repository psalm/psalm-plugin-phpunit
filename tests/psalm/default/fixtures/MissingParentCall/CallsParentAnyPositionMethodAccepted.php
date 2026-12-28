<?php

// Calls to the parent in any position of the method are accepted

namespace MissingParentCall\CallsParentAnyPositionMethodAccepted;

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
  public static function setUpBeforeClass(): void {
    parent::setUpBeforeClass();
  }

  #[\Override]
  public static function tearDownAfterClass(): void {
    parent::tearDownAfterClass();
  }
}

final class FinallyTestCase extends BaseTestCase {
  #[\Override]
  protected function tearDown(): void {
    try {
      $this->assertTrue(true);
    } finally {
      parent::tearDown();
    }
  }
}

final class CaseInsensitiveTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    PARENT::SETUP();
  }
}

final class BranchTestCase extends BaseTestCase {
  #[\Override]
  public static function setUpBeforeClass(): void {
    if (random_int(0, 1) === 1) {
      parent::setUpBeforeClass();
    }
  }
}

final class NamedParentTestCase extends BaseTestCase {
  #[\Override]
  public static function tearDownAfterClass(): void {
    BaseTestCase::tearDownAfterClass();
  }
}
