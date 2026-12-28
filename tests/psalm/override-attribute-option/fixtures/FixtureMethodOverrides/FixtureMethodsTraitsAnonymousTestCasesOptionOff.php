<?php

// Fixture methods of traits and anonymous test cases when the option is off

namespace FixtureMethodOverrides\FixtureMethodsTraitsAnonymousTestCasesOptionOff;

use PHPUnit\Framework\TestCase;

trait RefreshesDatabase {
  protected function setUp(): void {
    parent::setUp();
  }
}

final class MyTestCase extends TestCase {
  use RefreshesDatabase;

  public function testAnonymous(): void {
    // error: InternalMethod "Constructor PHPUnit\Framework\TestCase::__construct is internal to PHPUnit but called from FixtureMethodOverrides\FixtureMethodsTraitsAnonymousTestCasesOptionOff\MyTestCase::testAnonymous"
    $test = new class ('name') extends TestCase {
      protected function tearDown(): void {
        parent::tearDown();
      }
    };
    // error: InternalMethod "The method PHPUnit\Framework\TestCase::name is internal to PHPUnit but called from FixtureMethodOverrides\FixtureMethodsTraitsAnonymousTestCasesOptionOff\MyTestCase::testAnonymous"
    $this->assertSame('name', $test->name());
  }
}
