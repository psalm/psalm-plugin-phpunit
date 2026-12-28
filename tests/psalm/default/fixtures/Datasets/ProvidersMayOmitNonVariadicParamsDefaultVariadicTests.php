<?php

// Providers may omit non-variadic params with default for variadic tests

namespace Datasets\ProvidersMayOmitNonVariadicParamsDefaultVariadicTests;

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
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $i, string $s = "", ...$rest) {}
}
