<?php

namespace Assertions\PsalterFixesAssertionsReportedInfoBelowErrorLevel1;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testLevel(): void {
    $int = random_int(0, 1);
    $this->assertSame(1, $int);
  }
}
