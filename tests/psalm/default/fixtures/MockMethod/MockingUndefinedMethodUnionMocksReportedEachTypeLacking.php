<?php

// Mocking an undefined method on a union of mocks is reported for each type lacking it

namespace MockMethod\MockingUndefinedMethodUnionMocksReportedEachTypeLacking;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Mailer {
  /** @psalm-impure */
  public function send(): bool;

  /** @psalm-impure */
  public function sendInvoice(): bool;
}

/** @psalm-mutable */
interface Notifier {
  /** @psalm-impure */
  public function send(): bool;
}

final class MyTestCase extends TestCase {
  public function testMissingOnOneType(bool $flag): void {
    $mock = $flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodUnionMocksReportedEachTypeLacking\Notifier::sendInvoice()"
    $mock->method('sendInvoice')->willReturn(true);
  }

  public function testMissingOnEveryType(bool $flag): void {
    $mock = $flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodUnionMocksReportedEachTypeLacking\Mailer::sendInvoce()"
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodUnionMocksReportedEachTypeLacking\Notifier::sendInvoce()"
    $mock->method('sendInvoce')->willReturn(true);
  }

  public function testDefinedOnEveryType(bool $flag): void {
    $mock = $flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class);
    $mock->method('send')->willReturn(true);
  }

  public function testExpects(bool $flag): void {
    $mock = $flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodUnionMocksReportedEachTypeLacking\Notifier::sendInvoice()"
    $mock->expects($this->once())->method('sendInvoice')->willReturn(true);
  }

  public function testInlineUnion(bool $flag): void {
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodUnionMocksReportedEachTypeLacking\Notifier::sendInvoice()"
    ($flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class))->method('sendInvoice');
  }
}
