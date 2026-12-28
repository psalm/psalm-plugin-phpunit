<?php

// A mixed-case #[Before] method produces no MissingConstructor

namespace Initializers\MixedCaseBeforeMethodProducesNoMissingConstructor;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  private int $cents;

  #[\PHPUnit\Framework\Attributes\Before]
  public function InitCents(): void {
    $this->cents = 100;
  }

  public function testCents(): void {
    $this->assertSame(100, $this->cents);
  }
}
