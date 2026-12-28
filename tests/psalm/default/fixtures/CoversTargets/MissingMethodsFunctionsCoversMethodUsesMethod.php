<?php

// Missing methods and functions in #[CoversMethod], #[UsesMethod], #[CoversFunction] and #[UsesFunction] are reported

namespace CoversTargets\MissingMethodsFunctionsCoversMethodUsesMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\UsesFunction;
use PHPUnit\Framework\Attributes\UsesMethod;

/** @psalm-pure */
final class Subject {
  /** @psalm-pure */
  public function run(): int {
    return 1;
  }
}

/** @psalm-pure */
function helper(): int {
  return 1;
}

// error: UndefinedMethod "#[CoversMethod] target CoversTargets\MissingMethodsFunctionsCoversMethodUsesMethod\Subject::nope is not defined"
#[CoversMethod(Subject::class, 'nope')]
// error: UndefinedMethod "#[UsesMethod] target CoversTargets\MissingMethodsFunctionsCoversMethodUsesMethod\Subject::gone is not defined"
#[UsesMethod(methodName: 'gone', className: Subject::class)]
// error: UndefinedFunction "#[CoversFunction] target CoversTargets\MissingMethodsFunctionsCoversMethodUsesMethod\missing is not defined"
#[CoversFunction('CoversTargets\MissingMethodsFunctionsCoversMethodUsesMethod\missing')]
// error: UndefinedFunction "#[UsesFunction] target CoversTargets\MissingMethodsFunctionsCoversMethodUsesMethod\absent is not defined"
#[UsesFunction('\CoversTargets\MissingMethodsFunctionsCoversMethodUsesMethod\absent')]
// error: UndefinedClass "Class, interface or enum named CoversTargets\MissingMethodsFunctionsCoversMethodUsesMethod\Missing does not exist"
#[CoversMethod(Missing::class, 'run')]
final class MyTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  public function testSomething(): void {}
}
