<?php

// A public test of the class replaces a trait method imported as protected

namespace DataProviders\PublicTestClassReplacesTraitMethodImportedProtected;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

trait HelperTrait
{
  public function testSomething(): void {
    $this->assertSame(1, 1);
  }
}

final class MyTestCase extends TestCase
{
  use HelperTrait {
    testSomething as protected;
  }

  // error: UndefinedMethod "Provider method DataProviders\PublicTestClassReplacesTraitMethodImportedProtected\MyTestCase::missing is not defined"
  #[DataProvider('missing')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
