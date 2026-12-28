<?php

// Providers may not omit non-variadic params with no default for variadic tests

namespace Datasets\ProvidersMayNotOmitNonVariadicParamsNoDefaultVariadic;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string,array{int}>
   * @psalm-pure
   */
  public static function provide() {
    yield "data set" => [1];
  }
  /**
   * @param int ...$rest
   * @return void
   * @psalm-capabilities read-props
   */
  // error: TooFewArguments "Too few arguments for Datasets\ProvidersMayNotOmitNonVariadicParamsNoDefaultVariadic\MyTestCase::testSomething - expecting at least 2, but saw 1 provided by Datasets\ProvidersMayNotOmitNonVariadicParamsNoDefaultVariadic\MyTestCase::provide():(iterable[pure]<string, list{int}>)"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $i, string $s, ...$rest) {}
}
