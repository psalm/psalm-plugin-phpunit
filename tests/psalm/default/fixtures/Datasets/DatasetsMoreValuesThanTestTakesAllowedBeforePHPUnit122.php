<?php

// Datasets with more values than the test takes are allowed before PHPUnit 12.2

namespace Datasets\DatasetsMoreValuesThanTestTakesAllowedBeforePHPUnit122;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class MyTestCase extends TestCase {
  #[TestWith([1, 2])]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
