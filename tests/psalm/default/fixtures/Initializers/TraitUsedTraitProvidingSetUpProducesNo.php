<?php

// A trait used by a trait providing setUp produces no MissingConstructor

namespace Initializers\TraitUsedTraitProvidingSetUpProducesNo;

use PHPUnit\Framework\TestCase;

trait Init {
  private int $x;

  protected function setUp(): void {
    $this->x = 1;
  }
}

trait Wrapper {
  use Init;
}

final class MyTestCase extends TestCase {
  use Wrapper;

  public function testSomething(): void {
    $this->assertSame(1, $this->x);
  }
}
