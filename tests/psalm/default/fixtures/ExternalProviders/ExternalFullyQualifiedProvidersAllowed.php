<?php

// External fully qualified providers are allowed

namespace ExternalProviders\ExternalFullyQualifiedProvidersAllowed;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<string, array<int,int>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield "dataset name" => [1];
  }
}

final class MyTestCase extends TestCase {
  /**
   * @dataProvider \ExternalProviders\ExternalFullyQualifiedProvidersAllowed\External::provide
   * @psalm-capabilities read-props
   */
  public function testSomething(int $_p): void {}
}
