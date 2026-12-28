<?php

// The PHPUnit version pin survives a config with its own autoloader

namespace DocblockMetadata\PHPUnitVersionPinSurvivesConfigOwnAutoloader;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  #[TestWith([1, 2])]
  public function testSomething(int $number): void {
    $this->assertSame(1, $number);
  }
}
