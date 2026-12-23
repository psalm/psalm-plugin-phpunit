<?php

// Psalter fixes the assertion issues with all

namespace Assertions\PsalterFixesAssertionIssuesAll;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testAll(): void {
    $value = random_int(0, 1) ? 1 : null;
    $flag = random_int(0, 1) === 1;
    $int = random_int(0, 1);
    $items = ['a', 'b'];
    $this->assertSame(null, $value);
    $this->assertEquals(true, $flag);
    $this->assertEquals(1, $int);
    $this->assertSame(2, count($items));
  }
}
