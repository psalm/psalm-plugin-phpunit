<?php

// Annotation without a value is reported instead of a provider error

namespace AnnotationParsing\AnnotationWithoutValueReportedInsteadProviderError;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /** @dataProvider*/ // error: InvalidPhpUnitAnnotation "Annotation "@dataProvider" has no value"
  public function testSomething(): void {
    $this->expectNotToPerformAssertions();
  }
}
