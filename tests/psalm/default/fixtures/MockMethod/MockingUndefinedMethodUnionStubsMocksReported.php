<?php

// Mocking an undefined method on a union of stubs and mocks is reported

namespace MockMethod\MockingUndefinedMethodUnionStubsMocksReported;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Mailer {
  /** @psalm-impure */
  public function sendInvoice(): bool;
}

/** @psalm-mutable */
interface Notifier {
  /** @psalm-impure */
  public function send(): bool;
}

final class MyTestCase extends TestCase {
  public function testStubAndMock(bool $flag): void {
    $double = $flag ? $this->createStub(Mailer::class) : $this->createMock(Notifier::class);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodUnionStubsMocksReported\Notifier::sendInvoice()"
    $double->method('sendInvoice')->willReturn(true);
  }

  public function testStubs(bool $flag): void {
    $double = $flag ? $this->createStub(Mailer::class) : $this->createStub(Notifier::class);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodUnionStubsMocksReported\Mailer::send()"
    $double->method('send')->willReturn(true);
  }
}
