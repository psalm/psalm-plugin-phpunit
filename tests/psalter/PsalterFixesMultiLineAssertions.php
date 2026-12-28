<?php

// Psalter fixes multi-line assertions

namespace Assertions\PsalterFixesMultiLineAssertions;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testMultiLine(): void {
    $value = random_int(0, 1) ? 1 : null;
    $flag = random_int(0, 1) === 1;
    $int = random_int(0, 1);
    $this->assertSame(
      null,
      $value,
    );
    $this->assertNotSame(
      $flag,
      true,
    );
    $this->assertEquals(
      1,
      $int,
    );
  }
}
