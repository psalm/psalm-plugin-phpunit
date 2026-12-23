<?php

// Malformed annotation in a trait shared by several test cases is reported once

namespace AnnotationParsing\MalformedAnnotationTraitSharedSeveralTestCasesReported;

use PHPUnit\Framework\TestCase;

/**
 * @covers */ // error: InvalidPhpUnitAnnotation "Annotation "@covers" has no value"
trait HelperTrait
{
}

final class FirstTest extends TestCase
{
  use HelperTrait;
}

final class SecondTest extends TestCase
{
  use HelperTrait;
}
