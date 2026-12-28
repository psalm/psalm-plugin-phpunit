<?php

// #[DataProviderExternal] of a trait test method is checked

namespace ExternalProviders\DataProviderExternalTraitTestMethodChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<string, array<int,string>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield "dataset name" => ["1"];
  }
}

trait MyTestTrait {
  // error: InvalidArgument "Argument 1 of ExternalProviders\DataProviderExternalTraitTestMethodChecked\MyTestCase::testInTrait expects int, string provided by ExternalProviders\DataProviderExternalTraitTestMethodChecked\External::provide():(iterable[pure]<string, array<int, string>>)"
  #[Attributes\DataProviderExternal(External::class, 'provide')]
  public function testInTrait(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class MyTestCase extends TestCase {
  use MyTestTrait;
}
