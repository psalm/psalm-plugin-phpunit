<?php

// A testWith annotation without datasets is reported

namespace AnnotationParsing\TestWithAnnotationWithoutDatasetsReported;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @testWith */ // error: InvalidPhpUnitAnnotation "Annotation "@testWith" has no value"
  public function testEmpty(int $int): void {
    $this->assertSame(1, $int);
  }

  /** @testWith[1] */ // error: InvalidPhpUnitAnnotation "Annotation "@testWith" must be followed by a space and a value"
  public function testGlued(int $int): void {
    $this->assertSame(1, $int);
  }
}
