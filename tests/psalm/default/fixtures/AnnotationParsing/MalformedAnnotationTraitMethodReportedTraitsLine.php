<?php

// Malformed annotation in a trait method is reported on the trait's line

namespace AnnotationParsing\MalformedAnnotationTraitMethodReportedTraitsLine;

use PHPUnit\Framework\TestCase;

trait HelperTrait
{
  /** @dataProvider*/ // error: InvalidPhpUnitAnnotation "Annotation "@dataProvider" has no value"
  public function testFromTrait(): void {
    $this->expectNotToPerformAssertions();
  }
}

final class MyTestCase extends TestCase
{
  use HelperTrait;
}
