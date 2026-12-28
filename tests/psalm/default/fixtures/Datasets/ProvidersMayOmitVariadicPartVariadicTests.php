<?php

// Providers may omit variadic part for variadic tests

namespace Datasets\ProvidersMayOmitVariadicPartVariadicTests;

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
  public function testSomething(int $i, ...$rest) {}
}
