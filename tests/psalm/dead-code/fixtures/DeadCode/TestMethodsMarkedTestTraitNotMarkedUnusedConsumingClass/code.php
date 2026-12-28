<?php

// Test methods marked with #[Test] in a trait are not marked as unused when the consuming class does not import the Test attribute

namespace DeadCode\TestMethodsMarkedTestTraitNotMarkedUnusedConsumingClass;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  use MyTestTrait;
}
