<?php

// Invalid psalm annotation on an before initializer does not crash psalm

namespace Regressions\InvalidPsalmAnnotationBeforeInitializerDoesNotCrash;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @psalm-rm-Rf-slash
   * @return void
   * @psalm-capabilities read-props
   */
  #[\PHPUnit\Framework\Attributes\Before] // error: InvalidDocblock "Unrecognised annotation @psalm-rm-Rf-slash"
  public function preparation() {}
}
