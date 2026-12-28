<?php

// assertContains narrows a needle property, also one that a call may have changed

namespace AssertionNarrowing\AssertContainsNarrowsNeedlePropertyAlsoOneCallMayHave;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class Order {
  public string $status = '';
  /** @var list<'new'|'paid'> */
  public array $log = [];
}

final class Cashier {
  public function __construct(private readonly Order $order) {}

  public function pay(): void {
    $this->order->status = 'paid';
  }
}

final class MyTestCase extends TestCase {
  /** @param list<'paid'|'done'> $allowed */
  public function testPay(Order $order, array $allowed): void {
    $cashier = new Cashier($order);
    $order->status = 'new';
    $cashier->pay();
    self::assertContains($order->status, ['paid', 'done']);
    $literal = $order->status;
    $order->status = 'new';
    $cashier->pay();
    self::assertContains($order->status, $allowed);
    $variable = $order->status;
    assertType('\'paid\'|\'done\'', $literal);
    assertType('\'paid\'|\'done\'', $variable);
  }

  public function testLog(Order $order): void {
    self::assertContains($order->status, $order->log);
    $status = $order->status;
    $log = $order->log;
    assertType('\'new\'|\'paid\'', $status);
    assertType('non-empty-list<\'new\'|\'paid\'>', $log);
  }
}
