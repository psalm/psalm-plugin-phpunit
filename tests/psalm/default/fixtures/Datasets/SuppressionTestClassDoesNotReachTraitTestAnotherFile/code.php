<?php

// A suppression on the test class does not reach a trait test from another file

namespace Datasets\SuppressionTestClassDoesNotReachTraitTestAnotherFile;

use PHPUnit\Framework\TestCase;

/**
 * @psalm-suppress InvalidArgument */ // error: UnusedPsalmSuppress "This suppression is never used"
final class MyTestCase extends TestCase {
  use CentsTests;
}
