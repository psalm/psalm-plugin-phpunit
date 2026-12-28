<?php

// Psalter keeps an assertion issue suppressed in the config

namespace Assertions\PsalterKeepsAssertionIssueSuppressedConfig;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testConfigSuppressed(): void {
    $int = random_int(0, 1);
    $this->assertEquals(1, $int);
  }
}
