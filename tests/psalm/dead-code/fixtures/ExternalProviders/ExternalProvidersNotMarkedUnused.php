<?php

// External providers are not marked as unused

namespace ExternalProviders\ExternalProvidersNotMarkedUnused;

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
   * @psalm-capabilities read-props
   */
  #[\PHPUnit\Framework\Attributes\DataProviderExternal(External::class, 'provide')]
  public function testSomething(int $_p): void {}
}
