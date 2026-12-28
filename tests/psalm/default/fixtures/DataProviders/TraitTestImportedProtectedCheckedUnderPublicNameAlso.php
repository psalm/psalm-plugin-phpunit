<?php

// A trait test imported as protected is checked under the public name it is also imported with

namespace DataProviders\TraitTestImportedProtectedCheckedUnderPublicNameAlso;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

trait HelperTrait
{
  #[Test]
  // error: InvalidArgument "Argument 1 of DataProviders\TraitTestImportedProtectedCheckedUnderPublicNameAlso\HelperTrait::check expects int, string provided by DataProviders\TraitTestImportedProtectedCheckedUnderPublicNameAlso\MyTestCase::provide():(iterable[pure]<int, list{string}>)"
  #[DataProvider('provide')]
  public function check(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class MyTestCase extends TestCase
{
  use HelperTrait {
    check as protected;
    check as public verify;
  }

  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield ['a'];
  }
}
