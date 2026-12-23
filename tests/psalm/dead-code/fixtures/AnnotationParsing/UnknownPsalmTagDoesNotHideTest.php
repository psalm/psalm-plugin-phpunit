<?php

// Unknown @psalm tag does not hide @test

namespace AnnotationParsing\UnknownPsalmTagDoesNotHideTest;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @psalm-foo
   * @test
   */
  public function somethingElse(): void { // error: InvalidDocblock "Unrecognised annotation @psalm-foo"
    $this->assertTrue(true);
  }
}
