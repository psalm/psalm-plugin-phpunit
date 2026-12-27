<?php

// Fixture methods need the Override attribute by default

namespace FixtureMethodOverrides\FixtureMethodsNeedOverrideAttributeDefault;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  // error: MissingOverrideAttribute "Method FixtureMethodOverrides\FixtureMethodsNeedOverrideAttributeDefault\MyTestCase::setUp should have the "Override" attribute"
  protected function setUp(): void {
    parent::setUp();
  }
}
