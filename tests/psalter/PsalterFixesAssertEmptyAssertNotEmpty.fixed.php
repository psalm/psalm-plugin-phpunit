<?php

namespace Assertions\PsalterFixesAssertEmptyAssertNotEmpty;

use PHPUnit\Framework\TestCase;

final class Item {}

final class MyTestCase extends TestCase {
  /**
   * @param ''|'a' $empty
   * @param non-empty-string $zero
   * @param list<int> $list
   */
  public function check(?Item $item, bool $flag, Item|false $found, int $int, string $empty, string $zero, array $list): void {
    self::assertNull($item);
    self::assertFalse($flag, 'flag');
    self::assertFalse($found);
    self::assertSame(0, $int, 'int');
    self::assertSame('', $empty);
    $this->assertSame('0', $zero);
    static::assertCount(
      // the list
      0, $list,
      'list',
    );
  }

  public function not(?Item $item, bool $flag, Item|false $found, int $int): void {
    self::assertNotNull($item);
    self::assertTrue/* flag */($flag);
    self::assertNotFalse($found);
    self::assertNotSame(0, $int, 'int');
  }
}
