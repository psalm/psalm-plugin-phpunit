<?php

// A trait providing a #[Before] method produces no MissingConstructor

namespace Initializers\TraitProvidingBeforeMethodProducesNoMissingConstructor;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Before;

trait Init {
  private int $x;

  #[Before]
  protected function init(): void {
    $this->x = 1;
  }
}

final class MyTestCase extends TestCase {
  use Init;

  public function testSomething(): void {
    $this->assertSame(1, $this->x);
  }
}
