<?php

// Mocking an existing method is not reported

namespace MockMethod\MockingExistingMethodNotReported;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Sender {
  /** @psalm-impure */
  public function send(): bool;
}

/** @psalm-mutable */
interface Mailer extends Sender {}

/** @psalm-immutable */
trait Logs {
  /** @psalm-pure */
  public function log(): int { return 1; }
}

/** @psalm-mutable */
class Base {
  /** @psalm-impure */
  public function fromBase(): void {}
}

/**
 * @psalm-mutable
 * @method int magic()
 */
final class Child extends Base {
  use Logs;

  /** @psalm-impure */
  final public function finalMethod(): void {}

  /** @psalm-impure */
  private function hidden(): void {}

  /** @psalm-impure */
  public static function make(): void {}
}

/**
 * @psalm-mutable
 * @method int magicInterface()
 */
interface Magic {}

/** @psalm-mutable */
final class Dynamic {
  /** @psalm-impure */
  public function __call(string $name, array $arguments): mixed { return null; }
}

final class MyTestCase extends TestCase {
  public function testExisting(): void {
    $mailer = $this->createStub(Mailer::class);
    $mailer->method('send')->willReturn(true);
    $mailer->method('SEND')->willReturn(true);

    $child = $this->createMock(Child::class);
    $child->method('fromBase')->willReturn(null);
    $child->method('log')->willReturn(1);
    $child->method('hidden')->willReturn(null);
    $child->method('finalMethod')->willReturn(null);
    $child->method('make')->willReturn(null);
    $child->method('magic')->willReturn(1);

    $this->createStub(Magic::class)->method('magicInterface')->willReturn(1);
    $this->createStub(Dynamic::class)->method('anything')->willReturn(1);
  }
}
