<?php

// Psalter replaces assertEquals() with assertSame()

namespace Assertions\PsalterReplacesAssertEqualsAssertSame;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testEquals(): void {
    $int = random_int(0, 1);
    $text = (string) $int;
    $this->assertEquals(1, $int);
    self::assertNotEquals($int, 2);
    static::assertEquals('a', $text, 'The text must match');
    $this->assertNotEquals($text, strrev($text), 'Must differ');
  }
}
