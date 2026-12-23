<?php

// Mocking an undefined method is reported on typed properties and for every literal name

namespace MockMethod\MockingUndefinedMethodReportedTypedPropertiesEvery;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Mailer {
  /** @psalm-impure */
  public function sendInvoice(): bool;
}

final class MyTestCase extends TestCase {
  private const TYPO = 'sendInvoce';

  /** @var Mailer&\PHPUnit\Framework\MockObject\Stub */
  private $docblockStub;

  private \PHPUnit\Framework\MockObject\MockObject&Mailer $nativeMock;

  #[\Override]
  public function setUp(): void {
    $this->docblockStub = $this->createStub(Mailer::class);
    $this->nativeMock = $this->createMock(Mailer::class);
  }

  public function testProperties(): void {
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodReportedTypedPropertiesEvery\Mailer::sendInvoce()"
    $this->docblockStub->method('sendInvoce')->willReturn(true);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodReportedTypedPropertiesEvery\Mailer::sendInvoce()"
    $this->nativeMock->method(self::TYPO)->willReturn(true);
  }

  public function testUnion(): void {
    $mailer = $this->createStub(Mailer::class);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\MockingUndefinedMethodReportedTypedPropertiesEvery\Mailer::sendInvoce()"
    $mailer->method(random_int(0, 1) ? 'sendInvoice' : 'sendInvoce')->willReturn(true);
  }
}
