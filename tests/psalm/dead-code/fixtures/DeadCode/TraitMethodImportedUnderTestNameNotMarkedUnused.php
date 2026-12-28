<?php

// A trait method imported under a test name is not marked as unused

namespace DeadCode\TraitMethodImportedUnderTestNameNotMarkedUnused;

use PHPUnit\Framework\TestCase;

trait Checks {
  public function check(): void {
    $this->assertTrue(true);
  }
}

final class MyTestCase extends TestCase {
  use Checks {
    check as testCheck;
  }
}
