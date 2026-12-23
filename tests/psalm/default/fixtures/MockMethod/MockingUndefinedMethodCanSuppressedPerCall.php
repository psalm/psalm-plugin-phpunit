<?php

// Mocking an undefined method can be suppressed per call

namespace MockMethod\MockingUndefinedMethodCanSuppressedPerCall;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Mailer {
  /** @psalm-impure */
  public function sendInvoice(): bool;
}

final class MyTestCase extends TestCase {
  public function testSuppressed(): void {
    $mailer = $this->createStub(Mailer::class);
    /** @psalm-suppress UndefinedMethod */
    $mailer->method('sendInvoce')->willReturn(true);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodCanSuppressedPerCall\Mailer::sendInvoise()"
    $mailer->method('sendInvoise')->willReturn(true);
  }
}
