<?php

// Psalter replaces count comparisons with assertCount()

namespace Assertions\PsalterReplacesCountComparisonsAssertCount;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testCount(): void {
    $items = array_fill(0, random_int(1, 5), 'a');
    $object = new \ArrayObject($items);
    $expected = random_int(1, 5);
    $this->assertSame(3, count($items));
    self::assertSame($expected, \count($items, ), 'Message');
    static::assertNotSame(3, count($items));
    $this->assertEquals(3, $object->count());
    $this->assertNotEquals(3, (clone $object)->count());
    $this->assertSame(
      3, count(
        $items
      ), // items
    );
    $this->assertSame(
      3,
      $object
        ->count(),
      'Message', // why
    );
  }
}
