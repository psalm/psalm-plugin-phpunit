<?php

// Mock method calls Psalm cannot check are not reported

namespace MockMethod\MockMethodCallsPsalmCannotCheckNotReported;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Mailer {
  /** @psalm-impure */
  public function sendInvoice(): bool;
}

/** @psalm-mutable */
interface Auditor {
  /** @psalm-impure */
  public function expects(): Rule;
}

/** @psalm-mutable */
interface Dispatcher {
  /** @psalm-impure */
  public function expects(): \PHPUnit\Framework\MockObject\Stub&Mailer;
}

/** @psalm-mutable */
final class Rule {
  /** @psalm-impure */
  public function method(string $name): self { return $this; }
}

/** @psalm-mutable */
final class Configurable {
  /** @psalm-impure */
  public function method(string $name): bool { return true; }
}

final class MyTestCase extends TestCase {
  /** @psalm-pure */
  private static function typoName(): string {
    return 'typo';
  }

  public function testUnchecked(string $name): void {
    $mailer = $this->createMock(Mailer::class);
    $mailer->method($name)->willReturn(true);
    $mailer->method(self::typoName())->willReturn(true);
    $mailer->method($this->logicalOr('typo', 'sendInvoice'))->willReturn(true);

    $expectation = $mailer->expects($this->once());
    $expectation->method('typo')->willReturn(true);

    /** @psalm-suppress UndefinedClass */
    $this->createStub(MissingClass::class)->method('typo')->willReturn(true);

    $this->createStub(Configurable::class)->method('typo');
    $this->createStub(Auditor::class)->expects()->method('typo');
    $this->createStub(Dispatcher::class)->expects()->method('sendInvoice');

    $this->assertSame(1, 1);
  }
}
