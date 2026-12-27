<?php

namespace Assertions\PsalterReplacesCountComparisonsAssertCount;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testCount(): void {
    $items = array_fill(0, random_int(1, 5), 'a');
    $object = new \ArrayObject($items);
    $expected = random_int(1, 5);
    $this->assertCount(3, $items);
    self::assertCount($expected, $items, 'Message');
    static::assertNotCount(3, $items);
    $this->assertCount(3, $object);
    $this->assertNotCount(3, (clone $object));
    $this->assertCount(
      3, $items, // items
    );
    $this->assertCount(
      3,
      $object,
      'Message', // why
    );
  }
}
