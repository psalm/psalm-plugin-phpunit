<?php

// Descendant of a test that has #[Before] produces no MissingConstructor

namespace Initializers\DescendantTestBeforeProducesNoMissingConstructor;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-mutable */
interface I {
  /** @psalm-impure */
  public function work(): int;
}

class BaseTestCase extends TestCase {
  /** @var I&\PHPUnit\Framework\MockObject\Stub */
  protected $i;

  #[Attributes\Before]
  public function myInit(): void {
    $this->i = $this->createStub(I::class);
  }
}

class Intermediate extends BaseTestCase {}

final class MyTestCase extends Intermediate
{
  public function testSomething(): void {
    $this->i->method('work')->willReturn(1);

    $this->assertSame(1, $this->i->work());
  }
}
