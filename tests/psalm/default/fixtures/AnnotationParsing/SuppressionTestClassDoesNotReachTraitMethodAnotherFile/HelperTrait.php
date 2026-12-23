<?php

namespace AnnotationParsing\SuppressionTestClassDoesNotReachTraitMethodAnotherFile;

/**
 * @psalm-immutable
 */
trait HelperTrait
{
  /**
   * @return void
   * @psalm-capabilities read-props
   * @dataProvider*/ // error: InvalidPhpUnitAnnotation "Annotation "@dataProvider" has no value"
  public function testFromTrait() {}
}
