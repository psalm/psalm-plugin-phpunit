<?php

namespace Shared;

trait MyTestTrait {
  /**
   * @dataProvider Fixtures::provide
   */
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
