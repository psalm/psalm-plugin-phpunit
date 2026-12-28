<?php

// Mocking a property hook by name is not reported

namespace MockMethod\MockingPropertyHookNameNotReported;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Mailer {
  /** @psalm-impure */
  public function sendInvoice(): bool;
}

final class MyTestCase extends TestCase {
  public function testHooks(): void {
    $mailer = $this->createMock(Mailer::class);
    $mailer->method('$value::get')->willReturn(true);
    $mailer->method('$value::set')->willReturn(true);
  }
}
