<?php

// Data providers in test case when test methods are in trait are not marked as unused

namespace DeadCode\DataProvidersTestCaseTestMethodsTraitNotMarkedUnused;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-immutable */
trait MyTestTrait {
  /**
   * @return void
   * @psalm-capabilities read-props
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $_i) {}
}
final class MyTestCase extends TestCase {
  use MyTestTrait;
  /**
   * @return iterable<int,array{int}>
   * @psalm-pure
   */
  public static function provide() { return [[1]]; }
}
