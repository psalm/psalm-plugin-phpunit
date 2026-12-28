<?php

// A variadic test takes any number of values

namespace Datasets\VariadicTestTakesAnyNumberValues;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class MyTestCase extends TestCase {
  #[TestWith([1, 2, 3])]
  public function testSomething(int ...$values): void {
    $this->assertNotEmpty($values);
  }
}
