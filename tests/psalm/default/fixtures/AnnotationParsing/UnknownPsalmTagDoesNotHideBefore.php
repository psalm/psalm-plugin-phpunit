<?php

// Unknown @psalm tag does not hide @before

namespace AnnotationParsing\UnknownPsalmTagDoesNotHideBefore;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  private int $value;

  /**
   * @psalm-foo
   * @before
   */
  public function myInit(): void { // error: InvalidDocblock "Unrecognised annotation @psalm-foo"
    $this->value = 1;
  }

  public function testSomething(): void {
    $this->assertSame(1, $this->value);
  }
}
