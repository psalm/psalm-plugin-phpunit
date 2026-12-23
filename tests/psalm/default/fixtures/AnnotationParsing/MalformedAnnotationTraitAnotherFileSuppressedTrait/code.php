<?php

// Malformed annotation in a trait from another file is suppressed on the trait

namespace AnnotationParsing\MalformedAnnotationTraitAnotherFileSuppressedTrait;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  use HelperTrait;
}
