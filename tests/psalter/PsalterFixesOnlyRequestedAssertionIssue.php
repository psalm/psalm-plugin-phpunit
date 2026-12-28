<?php

// Psalter fixes only the requested assertion issue

namespace Assertions\PsalterFixesOnlyRequestedAssertionIssue;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testRequested(): void {
    $value = random_int(0, 1) ? 1 : null;
    $int = random_int(0, 1);
    $this->assertSame(null, $value);
    $this->assertEquals(1, $int);
  }
}
