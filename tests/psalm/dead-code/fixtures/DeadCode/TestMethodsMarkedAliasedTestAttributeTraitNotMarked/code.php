<?php

// Test methods marked with an aliased #[Test] attribute in a trait are not marked as unused when the consuming class does not import the alias

namespace DeadCode\TestMethodsMarkedAliasedTestAttributeTraitNotMarked;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  use MyTestTrait;
}
