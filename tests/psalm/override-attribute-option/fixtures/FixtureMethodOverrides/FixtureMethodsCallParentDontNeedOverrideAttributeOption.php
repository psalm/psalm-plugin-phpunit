<?php

// Fixture methods that call the parent don't need the Override attribute when the option is off

namespace FixtureMethodOverrides\FixtureMethodsCallParentDontNeedOverrideAttributeOption;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  protected function setUp(): void {
    parent::setUp();
  }

  protected function tearDown(): void {
    parent::tearDown();
  }

  public static function setUpBeforeClass(): void {
    parent::setUpBeforeClass();
  }

  public static function tearDownAfterClass(): void {
    parent::tearDownAfterClass();
  }

  protected function assertPreConditions(): void {
    parent::assertPreConditions();
  }

  protected function assertPostConditions(): void {
    parent::assertPostConditions();
  }
}
