<?php

// Malformed annotation in the class docblock of a used trait is reported

namespace AnnotationParsing\MalformedAnnotationClassDocblockUsedTraitReported;

use PHPUnit\Framework\TestCase;

/**
 * @group */ // error: InvalidPhpUnitAnnotation "Annotation "@group" has no value"
trait HelperTrait
{
}

final class MyTestCase extends TestCase
{
  use HelperTrait;
}
