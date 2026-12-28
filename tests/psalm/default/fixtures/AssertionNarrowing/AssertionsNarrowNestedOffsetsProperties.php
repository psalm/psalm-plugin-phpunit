<?php

// Assertions narrow nested offsets and properties

namespace AssertionNarrowing\AssertionsNarrowNestedOffsetsProperties;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class Order {
  /** @var array{k?: int} */
  public array $data = [];
}
final class MyTestCase extends TestCase {
  /** @var list<int> */
  private array $items = [];
  /** @var list<int> */
  private static array $shared = [];

  /**
   * @param array{x: array{k?: int}} $nested
   * @param list<array{id: int}> $rows
   */
  public function testNested(array $nested, array $rows, Order $order): void {
    self::assertArrayHasKey('k', $nested['x']);
    self::assertGreaterThan(0, $rows[0]['id']);
    self::assertArrayHasKey('k', $order->data);
    self::assertCount(1, $this->items);
    self::assertCount(1, self::$shared);
    $data = $order->data;
    $items = $this->items;
    $shared = self::$shared;
    assertType('array{x: array{k: int}}', $nested);
    assertType('list{array{id: int<1, max>}, ...<array{id: int}>}', $rows);
    assertType('array{k: int}', $data);
    assertType('non-empty-list<int>', $items);
    assertType('non-empty-list<int>', $shared);
  }
}
