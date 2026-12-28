<?php

// A method that is only mocked by name is still reported as unused

namespace MockMethod\MethodOnlyMockedNameStillReportedUnused;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
abstract class Mailer {
  /** @psalm-impure */
  // error: PossiblyUnusedMethod "Cannot find any calls to method MockMethod\MethodOnlyMockedNameStillReportedUnused\Mailer::sendInvoice"
  public function sendInvoice(): bool { return true; }
}

final class MyTestCase extends TestCase {
  public function testMocked(): void {
    $mailer = $this->createMock(Mailer::class);
    $mailer->method('sendInvoice')->willReturn(true);
    $this->createPartialMock(Mailer::class, ['sendInvoice']);
    $this->getMockBuilder(Mailer::class)->onlyMethods(['sendInvoice']);
    $this->createConfiguredMock(Mailer::class, ['sendInvoice' => true]);
    self::createConfiguredStub(Mailer::class, ['sendInvoice' => true]);
    $this->assertSame(1, 1);
  }
}
