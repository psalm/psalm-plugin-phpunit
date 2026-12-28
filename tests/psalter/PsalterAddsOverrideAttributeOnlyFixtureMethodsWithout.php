<?php

// Psalter adds the Override attribute only to fixture methods without a parent call when the option is off

namespace FixtureMethodOverrides\PsalterAddsOverrideAttributeOnlyFixtureMethodsWithout;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  protected function setUp(): void {
    parent::setUp();
  }

  protected function tearDown(): void {
  }
}
