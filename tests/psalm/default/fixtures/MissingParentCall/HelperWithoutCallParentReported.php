<?php

// A hook whose helpers do not call the parent hook is reported

namespace MissingParentCall\HelperWithoutCallParentReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

final class HelperTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void { // error: MissingParentCall "Missing call to parent::setUp()"
    $this->boot();
    self::assertSame(1, random_int(0, 1));
  }

  /** The parent hook is not called here, nor by any method called here. */
  private function boot(): void {
    echo 'boot';
  }

  /** @api */
  public function unrelated(): void {
    parent::setUp();
  }
}

trait UsesDatabase {
  protected function setUp(): void {
    echo 'database';
  }
}

final class AliasTestCase extends BaseTestCase {
  use UsesDatabase {
    setUp as setUpDatabase;
  }

  #[\Override]
  protected function setUp(): void { // error: MissingParentCall "Missing call to parent::setUp()"
    $this->setUpDatabase();
  }
}

final class OtherHookTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void { // error: MissingParentCall "Missing call to parent::setUp()"
    $this->reset();
  }

  private function reset(): void {
    parent::tearDown();
  }
}
