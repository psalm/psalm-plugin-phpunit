<?php

// Unknown @psalm tag does not hide a malformed annotation

namespace AnnotationParsing\UnknownPsalmTagDoesNotHideMalformedAnnotation;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @psalm-foo
   * @dataProvider */ // error: InvalidPhpUnitAnnotation "Annotation "@dataProvider" has no value"
  public function testSomething(): void { // error: InvalidDocblock "Unrecognised annotation @psalm-foo"
    $this->expectNotToPerformAssertions();
  }
}
