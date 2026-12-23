<?php

// Invalid psalm annotation on a test does not crash psalm

namespace Regressions\InvalidPsalmAnnotationTestDoesNotCrashPsalm;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @test
   * @psalm-force-push-master
   * @return void
   * @psalm-capabilities read-props
   */
  public function doThings() {} // error: InvalidDocblock "Unrecognised annotation @psalm-force-push-master"
}
