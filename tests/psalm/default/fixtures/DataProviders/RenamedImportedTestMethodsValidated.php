<?php

// Renamed imported test methods are validated

namespace DataProviders\RenamedImportedTestMethodsValidated;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-immutable */
trait MyTestTrait {
  /**
   * @return void
   * @psalm-capabilities read-props
   */
  // error: UndefinedMethod "Provider method DataProviders\RenamedImportedTestMethodsValidated\MyTestCase::provide is not defined"
  #[Attributes\DataProvider('provide')]
  public function foo(int $_i) {}
}
final class MyTestCase extends TestCase {
  use MyTestTrait { foo as testAnything; }
}
