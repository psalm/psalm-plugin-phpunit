<?php

// Methods that don't call their parent method need the Override attribute when the option is off

namespace FixtureMethodOverrides\MethodsDontCallTheirParentMethodNeedOverrideAttribute;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  // error: MissingOverrideAttribute "Method FixtureMethodOverrides\MethodsDontCallTheirParentMethodNeedOverrideAttribute\MyTestCase::setUp should have the "Override" attribute"
  protected function setUp(): void {
  }

  // error: MissingOverrideAttribute "Method FixtureMethodOverrides\MethodsDontCallTheirParentMethodNeedOverrideAttribute\MyTestCase::tearDown should have the "Override" attribute"
  protected function tearDown(): void {
    parent::setUp();
  }

  // error: MissingOverrideAttribute "Method FixtureMethodOverrides\MethodsDontCallTheirParentMethodNeedOverrideAttribute\MyTestCase::assertPreConditions should have the "Override" attribute"
  protected function assertPreConditions(): void {
    (function (): void { parent::assertPreConditions(); })();
  }
}
