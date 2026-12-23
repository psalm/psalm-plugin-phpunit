<?php

namespace Assertions\PsalterReplacesAssertSameNullTrueFalseDedicated;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testDedicated(): void {
    $value = random_int(0, 1) ? 1 : null;
    $flag = random_int(0, 1) === 1;
    $this->assertNull($value);
    $this->assertNotNull($value);
    self::assertTrue($flag);
    self::assertNotTrue($flag);
    $this->assertFalse($flag, 'Must be false');
    $this->assertNotFalse($flag, 'Must not be false');
    $this->assertTrue($flag);
    $this->assertNotFalse($flag);
  }
}
