<?php

// Stateful grandchild test case with setUp produces no MissingConstructor

namespace Initializers\StatefulGrandchildTestCaseSetUpProducesNo;

use PHPUnit\Framework\TestCase;

class BaseTestCase extends TestCase {}

/** @psalm-mutable */
interface I {
  /** @psalm-impure */
  public function work(): int;
}

final class MyTestCase extends BaseTestCase
{
  /** @var I&\PHPUnit\Framework\MockObject\Stub */
  private $i;

  /** @return void */
  #[\Override]
  public function setUp(): void {
    $this->i = $this->createStub(I::class);
  }

  /** @return void */
  public function testSomething() {
    $this->i->method('work')->willReturn(1);

    $this->assertSame(1, $this->i->work());
  }
}
