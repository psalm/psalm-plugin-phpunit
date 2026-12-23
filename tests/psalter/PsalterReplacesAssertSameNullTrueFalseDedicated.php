<?php

// Psalter replaces assertSame(null|true|false) with the dedicated assertion

namespace Assertions\PsalterReplacesAssertSameNullTrueFalseDedicated;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testDedicated(): void {
    $value = random_int(0, 1) ? 1 : null;
    $flag = random_int(0, 1) === 1;
    $this->assertSame(null, $value);
    $this->assertNotSame($value, null);
    self::assertSame(true, $flag);
    self::assertNotSame($flag, true);
    $this->assertSame(false, $flag, 'Must be false');
    $this->assertNotSame($flag, false, 'Must not be false');
    $this->assertEquals(true, $flag);
    $this->assertNotEquals(false, $flag);
  }
}
