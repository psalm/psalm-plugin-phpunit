<?php

// assertEquals suggestion can be suppressed in the config

namespace Assertions\AssertEqualsSuggestionCanSuppressedConfig;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testEquals(): void {
    $this->assertEquals(1, random_int(0, 1));
  }
}
