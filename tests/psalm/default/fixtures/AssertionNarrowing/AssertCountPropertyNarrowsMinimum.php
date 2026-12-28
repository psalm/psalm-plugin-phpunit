<?php

// assertCount narrows a property to the minimum number of items, and a local variable to the exact one

namespace AssertionNarrowing\AssertCountPropertyNarrowsMinimum;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class Order {
  /** @var list<int> */
  public array $items = [];

  /** @var array{from?: string, to?: string} */
  public array $period = [];

  public const KEY = 'items';
}

final class OrderTest extends TestCase {
  /** @param array<string, list<int>> $rows */
  public function testCount(Order $order, array $rows): void {
    self::assertCount(2, $order->items);
    $items = $order->items;
    assertType('list{int, int, ...<int>}', $items);
    self::assertCount(2, $items);
    assertType('list{int, int}', $items);
    self::assertCount(2, $rows[Order::KEY]);
    $row = $rows[Order::KEY];
    assertType('list{int, int}', $row);
  }

  public function testOptionalKeys(Order $order): void {
    self::assertCount(2, $order->period);
    self::assertSame('a', $order->period['from']);
  }
}
