<?php

// Providers generating incompatible datasets for variadic tests are reported

namespace Datasets\ProvidersGeneratingIncompatibleDatasetsVariadicTests;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string,array{0: float, 1?:string}>
   * @psalm-pure
   */
  public static function provide() {
    yield "data set" => [1., "a"];
  }
  /**
   * @return void
   * @psalm-capabilities read-props
   */
  // error: InvalidArgument "Argument 2 of Datasets\ProvidersGeneratingIncompatibleDatasetsVariadicTests\MyTestCase::testSomething expects float, string provided by Datasets\ProvidersGeneratingIncompatibleDatasetsVariadicTests\MyTestCase::provide():(iterable[pure]<string, array{0: float, 1?: string}>)"
  #[Attributes\DataProvider('provide')]
  public function testSomething(float ...$rest) {}
}
