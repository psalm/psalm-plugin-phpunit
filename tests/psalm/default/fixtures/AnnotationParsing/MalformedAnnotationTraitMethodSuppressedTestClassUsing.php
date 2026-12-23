<?php

// Malformed annotation in a trait method is suppressed on the test class using the trait

namespace AnnotationParsing\MalformedAnnotationTraitMethodSuppressedTestClassUsing;

use PHPUnit\Framework\TestCase;

/** @psalm-immutable */
trait HelperTrait
{
  /**
   * @return void
   * @psalm-capabilities read-props
   * @dataProvider*/
  public function testFromTrait() {}
}

/**
 * @psalm-suppress InvalidPhpUnitAnnotation
 */
final class MyTestCase extends TestCase
{
  use HelperTrait;
}
