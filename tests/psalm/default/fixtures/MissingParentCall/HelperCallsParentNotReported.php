<?php

// A hook that calls the parent through a helper of the class or its trait is not reported

namespace MissingParentCall\HelperCallsParentNotReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }

  #[\Override]
  public static function setUpBeforeClass(): void {
    parent::setUpBeforeClass();
  }
}

final class PrivateHelperTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    $this->boot();
  }

  #[\Override]
  public static function setUpBeforeClass(): void {
    self::bootClass();
  }

  private function boot(): void {
    parent::setUp();
  }

  private static function bootClass(): void {
    parent::setUpBeforeClass();
  }
}

trait BootsDatabase {
  private function bootDatabase(): void {
    parent::setUp();
  }
}

final class TraitHelperTestCase extends BaseTestCase {
  use BootsDatabase;

  #[\Override]
  protected function setUp(): void {
    $this->bootDatabase();
  }
}

final class NestedHelperTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    $this->boot();
  }

  private function boot(): void {
    $this->bootDatabase();
  }

  private function bootDatabase(): void {
    parent::setUp();
  }
}

final class CallableHelperTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    call_user_func([$this, 'boot']);
  }

  protected function boot(): void {
    parent::setUp();
  }
}
