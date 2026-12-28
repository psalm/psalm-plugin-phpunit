<?php

// Test methods marked with a partially-imported #[Attributes\Test] in a trait are not marked as unused when the consuming class does not import the namespace

namespace DeadCode\TestMethodsMarkedPartiallyImportedAttributesTestTrait;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  use MyTestTrait;
}
