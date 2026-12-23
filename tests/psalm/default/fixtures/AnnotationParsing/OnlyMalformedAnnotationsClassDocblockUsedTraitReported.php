<?php

// Only malformed annotations in the class docblock of a used trait are reported

namespace AnnotationParsing\OnlyMalformedAnnotationsClassDocblockUsedTraitReported;

use PHPUnit\Framework\TestCase;

/**
 * @group slow
 */
trait WellFormedTrait
{
}

/**
 * @group
 */
trait UnusedTrait
{
}

/**
 * @covers */ // error: InvalidPhpUnitAnnotation "Annotation "@covers" has no value"
trait MalformedTrait
{
}

final class MyTestCase extends TestCase
{
  use WellFormedTrait, MalformedTrait;
}
