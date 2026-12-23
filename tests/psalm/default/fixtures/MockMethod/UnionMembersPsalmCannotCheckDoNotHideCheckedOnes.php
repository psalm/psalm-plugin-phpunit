<?php

// Union members Psalm cannot check do not hide the checked ones

namespace MockMethod\UnionMembersPsalmCannotCheckDoNotHideCheckedOnes;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Mailer {
  /** @psalm-impure */
  public function sendInvoice(): bool;
}

/** @psalm-mutable */
final class Configurable {
  /** @psalm-impure */
  public function method(string $name): bool { return true; }
}

final class MyTestCase extends TestCase {
  public function testOwnMethod(bool $flag): void {
    $double = $flag ? $this->createMock(Mailer::class) : new Configurable();
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UnionMembersPsalmCannotCheckDoNotHideCheckedOnes\Mailer::typo()"
    $double->method('typo');
  }

  public function testNotADouble(bool $flag): void {
    $double = $flag ? $this->createMock(Mailer::class) : null;
    // error: PossiblyNullReference "Cannot call method method on possibly null value"
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UnionMembersPsalmCannotCheckDoNotHideCheckedOnes\Mailer::typo()"
    $double->method('typo');
  }
}
