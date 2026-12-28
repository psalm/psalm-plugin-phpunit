<?php

// Test methods and providers in trait used by a test case are validated

namespace DataProviders\TestMethodsProvidersTraitUsedTestCaseValidated;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-immutable */
trait MyTestTrait {
  /**
   * @return void
   * @psalm-capabilities read-props
   */
  // error: InvalidArgument "Argument 1 of DataProviders\TestMethodsProvidersTraitUsedTestCaseValidated\MyTestCase::testSomething expects string, int provided by DataProviders\TestMethodsProvidersTraitUsedTestCaseValidated\MyTestTrait::provide():(iterable<int, array<array-key, int>>)"
  #[Attributes\DataProvider('provide')]
  public function testSomething(string $_p) {}
  /**
   * @return iterable<int,int[]>
   * @psalm-pure
   */
  public static function provide() { return [[1]]; }
}

final class MyTestCase extends TestCase {
  use MyTestTrait;
}
