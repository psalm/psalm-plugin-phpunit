<?php

// Test methods in traits are not marked as unused

namespace DeadCode\TestMethodsTraitsNotMarkedUnused;

use PHPUnit\Framework\TestCase;

/** @psalm-immutable */
trait MyTestTrait {
  /**
   * @return void
   * @psalm-capabilities read-props
   */
  public function testSomething() {}
}
final class MyTestCase extends TestCase {
  use MyTestTrait;
}
