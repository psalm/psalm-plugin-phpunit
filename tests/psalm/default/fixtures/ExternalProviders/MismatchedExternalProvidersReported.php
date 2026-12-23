<?php

// Mismatched external providers are reported

namespace ExternalProviders\MismatchedExternalProvidersReported;

use PHPUnit\Framework\TestCase;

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

final class MyTestCase extends TestCase {
  /**
   * @psalm-capabilities read-props
   * @dataProvider External::provide */ // error: InvalidArgument "Argument 1 of ExternalProviders\MismatchedExternalProvidersReported\MyTestCase::testSomething expects int, string provided by ExternalProviders\MismatchedExternalProvidersReported\External::provide():(iterable[pure]<string, array<int, string>>)"
  public function testSomething(int $_p): void {}
}
