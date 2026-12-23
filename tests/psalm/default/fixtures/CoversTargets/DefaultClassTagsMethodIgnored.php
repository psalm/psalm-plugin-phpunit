<?php

// Default class tags on a method are ignored

namespace CoversTargets\DefaultClassTagsMethodIgnored;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
final class Subject {
  /** @psalm-pure */
  public function run(): int {
    return 1;
  }
}

final class MyTestCase extends TestCase {
  /**
   * @coversDefaultClass \CoversTargets\DefaultClassTagsMethodIgnored\Missing
   * @psalm-capabilities read-props
   * @covers ::run */ // error: UndefinedFunction "@covers target ::run is not defined"
  public function testFirst(): void {}

  /**
   * @psalm-capabilities read-props
   * @covers ::run */ // error: UndefinedFunction "@covers target ::run is not defined"
  public function testSecond(): void {}
}
