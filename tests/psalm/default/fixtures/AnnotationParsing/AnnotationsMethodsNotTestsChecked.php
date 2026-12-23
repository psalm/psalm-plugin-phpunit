<?php

// Annotations on methods that are not tests are checked

namespace AnnotationParsing\AnnotationsMethodsNotTestsChecked;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @psalm-pure
   * @dataProvider */ // error: InvalidPhpUnitAnnotation "Annotation "@dataProvider" has no value"
  public function helper(): int {
    return 1;
  }
}
