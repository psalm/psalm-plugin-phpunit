<?php

// Descendant of a test case whose trait provides setUp produces no MissingConstructor

namespace Initializers\DescendantTestCaseWhoseTraitProvidesSetUpProducesNo;

use PHPUnit\Framework\TestCase;

trait Init {
  protected int $x;

  protected function setUp(): void {
    $this->x = 1;
  }
}

abstract class BaseTestCase extends TestCase {
  use Init;
}

final class MyTestCase extends BaseTestCase {
  public function testSomething(): void {
    $this->assertSame(1, $this->x);
  }
}
