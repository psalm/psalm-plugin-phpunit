<?php

// Unreferenced non-test methods are marked as unused

namespace DeadCode\UnreferencedNonTestMethodsMarkedUnused;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @return void
   */
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\UnreferencedNonTestMethodsMarkedUnused\MyTestCase::somethingElse"
  public function somethingElse(int $int) {
    $this->assertSame(1, $int);
  }
}
