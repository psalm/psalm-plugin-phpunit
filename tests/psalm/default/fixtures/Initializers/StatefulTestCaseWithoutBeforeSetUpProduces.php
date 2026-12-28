<?php

// Stateful test case without #[Before] or setUp produces PropertyNotSetInConstructor

namespace Initializers\StatefulTestCaseWithoutBeforeSetUpProduces;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface I {
  /** @psalm-impure */
  public function work(): int;
}

final class MyTestCase extends TestCase
{
  /** @var I&\PHPUnit\Framework\MockObject\Stub */
  // error: PropertyNotSetInConstructor "Property Initializers\StatefulTestCaseWithoutBeforeSetUpProduces\MyTestCase::$i is not defined in constructor of Initializers\StatefulTestCaseWithoutBeforeSetUpProduces\MyTestCase or in any private or final methods called in the constructor"
  private $i;

  /** @return void */
  public function myInit(): void {
    $this->i = $this->createStub(I::class);
  }

  /** @return void */
  public function testSomething() {
    $this->i->method('work')->willReturn(1);

    $this->assertSame(1, $this->i->work());
  }
}
