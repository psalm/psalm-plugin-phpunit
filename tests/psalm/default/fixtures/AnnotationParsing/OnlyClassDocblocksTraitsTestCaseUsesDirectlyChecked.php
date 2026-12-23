<?php

// Only the class docblocks of the traits a test case uses directly are checked

namespace AnnotationParsing\OnlyClassDocblocksTraitsTestCaseUsesDirectlyChecked;

use PHPUnit\Framework\TestCase;

/**
 * @group
 */
trait InnerTrait
{
}

/**
 * @covers */ // error: InvalidPhpUnitAnnotation "Annotation "@covers" has no value"
trait OuterTrait
{
  use InnerTrait;
}

final class MyTestCase extends TestCase
{
  use OuterTrait;
}
