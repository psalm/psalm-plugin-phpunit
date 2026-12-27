<?php

namespace FixtureMethodOverrides\PsalterAddsOverrideAttributeOnlyFixtureMethodsWithout;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  protected function setUp(): void {
    parent::setUp();
  }

  #[\Override]
  protected function tearDown(): void {
  }
}
