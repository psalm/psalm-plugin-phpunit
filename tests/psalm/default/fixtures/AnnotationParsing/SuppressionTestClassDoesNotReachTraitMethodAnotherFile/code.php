<?php

// Suppression on the test class does not reach a trait method from another file

namespace AnnotationParsing\SuppressionTestClassDoesNotReachTraitMethodAnotherFile;

use PHPUnit\Framework\TestCase;

/**
 * @psalm-suppress InvalidPhpUnitAnnotation */ // error: UnusedPsalmSuppress "This suppression is never used"
final class MyTestCase extends TestCase
{
  use HelperTrait;
}
