<?php

namespace Assertions\PsalterFixesOnlyRequestedAssertionIssue;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testRequested(): void {
    $value = random_int(0, 1) ? 1 : null;
    $int = random_int(0, 1);
    $this->assertNull($value);
    $this->assertEquals(1, $int);
  }
}
