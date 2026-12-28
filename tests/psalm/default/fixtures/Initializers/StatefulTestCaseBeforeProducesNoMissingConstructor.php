<?php

// Stateful test case with #[Before] produces no MissingConstructor

namespace Initializers\StatefulTestCaseBeforeProducesNoMissingConstructor;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface I {
  /** @psalm-impure */
  public function work(): int;
}

final class MyTestCase extends TestCase
{
  /** @var I&\PHPUnit\Framework\MockObject\Stub */
  private $i;

  #[\PHPUnit\Framework\Attributes\Before]
  public function myInit(): void {
    $this->i = $this->createStub(I::class);
  }

  /** @return void */
  public function testSomething() {
    $this->i->method('work')->willReturn(1);

    $this->assertSame(1, $this->i->work());
  }
}
