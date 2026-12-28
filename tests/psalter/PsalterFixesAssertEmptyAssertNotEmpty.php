<?php

// Psalter fixes assertEmpty and assertNotEmpty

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
    self::assertEmpty($item);
    self::assertEmpty($flag, 'flag');
    self::assertEmpty($found);
    self::assertEmpty($int, 'int');
    self::assertEmpty($empty);
    $this->assertEmpty($zero);
    static::assertEmpty(
      // the list
      $list,
      'list',
    );
  }

  public function not(?Item $item, bool $flag, Item|false $found, int $int): void {
    self::assertNotEmpty($item);
    self::assertNotEmpty/* flag */($flag);
    self::assertNotEmpty($found);
    self::assertNotEmpty($int, 'int');
  }
}
