<?php

// Psalter fixes assertions reported as info below error level 1

namespace Assertions\PsalterFixesAssertionsReportedInfoBelowErrorLevel1;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testLevel(): void {
    $int = random_int(0, 1);
    $this->assertEquals(1, $int);
  }
}
