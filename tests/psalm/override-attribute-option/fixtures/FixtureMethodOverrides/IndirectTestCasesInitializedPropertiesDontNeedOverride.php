<?php

// Indirect test cases with initialized properties don't need the Override attribute when the option is off

namespace FixtureMethodOverrides\IndirectTestCasesInitializedPropertiesDontNeedOverride;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  protected \DateTimeImmutable $now;

  protected function setUp(): void {
    parent::setUp();
    $this->now = new \DateTimeImmutable();
  }
}

final class MyTestCase extends BaseTestCase {
  private \DateTimeImmutable $later;

  protected function setUp(): void {
    parent::setUp();
    $this->later = $this->now->modify('+1 day');
  }

  public function testLater(): void {
    $this->assertNotEquals($this->now, $this->later);
  }
}
