<?php

// A trait method aliased as setUp produces no MissingConstructor

namespace Initializers\TraitMethodAliasedSetUpProducesNoMissingConstructor;

use PHPUnit\Framework\TestCase;

trait Init {
  private int $x;

  protected function init(): void {
    $this->x = 1;
  }
}

final class MyTestCase extends TestCase {
  use Init {
    init as protected setUp;
  }

  public function testSomething(): void {
    $this->assertSame(1, $this->x);
  }
}
