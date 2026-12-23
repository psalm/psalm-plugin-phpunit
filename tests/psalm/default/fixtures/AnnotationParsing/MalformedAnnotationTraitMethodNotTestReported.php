<?php

// Malformed annotation on a trait method that is not a test is reported

namespace AnnotationParsing\MalformedAnnotationTraitMethodNotTestReported;

use PHPUnit\Framework\TestCase;

trait HelperTrait
{
  /**
   * @group */ // error: InvalidPhpUnitAnnotation "Annotation "@group" has no value"
  public function helper(): void {
  }
}

final class MyTestCase extends TestCase
{
  use HelperTrait;
}
