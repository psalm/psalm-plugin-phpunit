<?php

namespace AnnotationParsing\MalformedAnnotationTraitAnotherFileSuppressedTrait;

/**
 * @psalm-immutable
 * @psalm-suppress InvalidPhpUnitAnnotation
 */
trait HelperTrait
{
  /**
   * @return void
   * @psalm-capabilities read-props
   * @dataProvider*/
  public function testFromTrait() {}
}
