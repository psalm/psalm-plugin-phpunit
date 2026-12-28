<?php

// Inherited test methods are not marked as unused

namespace DeadCode\InheritedTestMethodsNotMarkedUnused;

use PHPUnit\Framework\TestCase;

abstract class IntermediateTest extends TestCase {
  /**
   * @return void
   * @psalm-capabilities read-props
   */
  public function testSomething() {}
}
final class MyTestCase extends IntermediateTest {
}
