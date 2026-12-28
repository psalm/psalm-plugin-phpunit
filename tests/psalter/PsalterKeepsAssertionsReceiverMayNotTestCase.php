<?php

// Psalter keeps assertions on a receiver that may not be a test case

namespace Assertions\PsalterKeepsAssertionsReceiverMayNotTestCase;

use PHPUnit\Framework\TestCase;

final class Helper {
  public function assertSame(mixed $expected, mixed $actual): void {
    if ($expected !== $actual) {
      throw new \RuntimeException('Not the same');
    }
  }
}

final class MyTestCase extends TestCase {
  public function check(MyTestCase|Helper $receiver, ?int $value): void {
    $receiver->assertSame(null, $value);
  }

  public function testNull(): void {
    $value = random_int(0, 1) ? 1 : null;
    $this->assertSame(null, $value);
  }
}
