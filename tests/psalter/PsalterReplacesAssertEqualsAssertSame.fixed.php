<?php

namespace Assertions\PsalterReplacesAssertEqualsAssertSame;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testEquals(): void {
    $int = random_int(0, 1);
    $text = (string) $int;
    $this->assertSame(1, $int);
    self::assertNotSame($int, 2);
    static::assertSame('a', $text, 'The text must match');
    $this->assertNotSame($text, strrev($text), 'Must differ');
  }
}
