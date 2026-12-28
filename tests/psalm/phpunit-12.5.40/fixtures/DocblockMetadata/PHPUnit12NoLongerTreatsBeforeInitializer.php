<?php

// PHPUnit 12 no longer treats @before as an initializer

namespace DocblockMetadata\PHPUnit12NoLongerTreatsBeforeInitializer;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface I {
  /** @psalm-impure */
  public function work(): int;
}

final class MyTestCase extends TestCase
{
  /** @var I&\PHPUnit\Framework\MockObject\Stub */
  // error: PropertyNotSetInConstructor "Property DocblockMetadata\PHPUnit12NoLongerTreatsBeforeInitializer\MyTestCase::$i is not defined in constructor of DocblockMetadata\PHPUnit12NoLongerTreatsBeforeInitializer\MyTestCase or in any private or final methods called in the constructor"
  private $i;

  /**
   * @before */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @before docblock tag, use #[Before] instead"
  public function myInit(): void {
    $this->i = $this->createStub(I::class);
  }

  public function testSomething(): void {
    $this->i->method('work')->willReturn(1);

    $this->assertSame(1, $this->i->work());
  }
}
