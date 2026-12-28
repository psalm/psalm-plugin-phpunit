<?php

namespace MissingParentCall\InheritedHelperAnotherFileCallsParentNotReported;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }

  protected function boot(): void {
    self::setUp();
  }
}
