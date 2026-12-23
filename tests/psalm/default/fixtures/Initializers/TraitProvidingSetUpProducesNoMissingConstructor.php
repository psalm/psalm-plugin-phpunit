<?php

// A trait providing setUp produces no MissingConstructor

namespace Initializers\TraitProvidingSetUpProducesNoMissingConstructor;

use PHPUnit\Framework\TestCase;

trait Init {
  private int $x;

  protected function setUp(): void {
    $this->x = 1;
  }
}

final class MyTestCase extends TestCase {
  use Init;

  public function testSomething(): void {
    $this->assertSame(1, $this->x);
  }
}
