<?php

// The data provider of a trait test method imported as protected is not checked

namespace DataProviders\DataProviderTraitTestMethodImportedProtectedNotChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

trait HelperTrait
{
  #[DataProvider('missing')]
  public function testHelper(string $s): void {
    $this->assertSame('a', $s);
  }
}

final class MyTestCase extends TestCase
{
  use HelperTrait {
    testHelper as protected;
  }

  public function testUses(): void {
    $this->testHelper('a');
  }
}
