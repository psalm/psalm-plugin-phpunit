<?php

// Untyped providers returns are not checked against test method signatures

namespace Datasets\UntypedProvidersReturnsNotCheckedAgainstTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @psalm-suppress MissingReturnType
   * @psalm-pure
   */
  public static function provide() {
    yield "data set" => ["a"];
  }
  /**
   * @return void
   * @psalm-capabilities read-props
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(string $_s) {}
}
