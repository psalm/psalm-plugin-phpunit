<?php

// Mocking an undefined method is reported

namespace MockMethod\MockingUndefinedMethodReported;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Mailer {
  /** @psalm-impure */
  public function sendInvoice(): bool;
}

final class MyTestCase extends TestCase {
  public function testMethods(): void {
    $mock = $this->createMock(Mailer::class);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodReported\Mailer::sendInvoce()"
    $mock->expects($this->once())->method('sendInvoce')->willReturn(true);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodReported\Mailer::sendInvoce()"
    $mock->method('sendInvoce')->willReturn(true);
    $mock->method('sendInvoice')->willReturn(true);

    $stub = $this->createStub(Mailer::class);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodReported\Mailer::sendInvoce()"
    $stub->method('sendInvoce')->willReturn(true);

    $configured = $this->createConfiguredMock(Mailer::class, ['sendInvoice' => true]);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodReported\Mailer::sendInvoce()"
    $configured->method('sendInvoce')->willReturn(true);

    $built = $this->getMockBuilder(Mailer::class)->getMock();
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodReported\Mailer::sendInvoce()"
    $built->method('sendInvoce')->willReturn(true);
  }
}
