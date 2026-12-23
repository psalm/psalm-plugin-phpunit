<?php

// Malformed annotation in the class docblock of a used trait can be suppressed on the trait or on the test class

namespace AnnotationParsing\MalformedAnnotationClassDocblockUsedTraitCanSuppressed;

use PHPUnit\Framework\TestCase;

/**
 * @psalm-suppress InvalidPhpUnitAnnotation
 * @group
 */
trait SuppressedTrait
{
}

/**
 * @covers */ // error: InvalidPhpUnitAnnotation "Annotation "@covers" has no value"
trait ReportedTrait
{
}

/**
 * @uses
 */
trait SuppressedByClassTrait
{
}

final class FirstTest extends TestCase
{
  use SuppressedTrait, ReportedTrait;
}

/**
 * @psalm-suppress InvalidPhpUnitAnnotation
 */
final class SecondTest extends TestCase
{
  use SuppressedByClassTrait;
}
