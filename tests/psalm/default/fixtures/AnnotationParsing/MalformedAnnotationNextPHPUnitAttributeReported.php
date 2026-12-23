<?php

// Malformed annotation next to a PHPUnit attribute is reported

namespace AnnotationParsing\MalformedAnnotationNextPHPUnitAttributeReported;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /** @depends*/ // error: InvalidPhpUnitAnnotation "Annotation "@depends" has no value"
  #[\PHPUnit\Framework\Attributes\Test]
  public function checkSomething(): void {
    $this->expectNotToPerformAssertions();
  }
}
