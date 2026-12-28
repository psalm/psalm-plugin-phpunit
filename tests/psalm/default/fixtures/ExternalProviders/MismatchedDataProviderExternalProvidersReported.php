<?php

// Mismatched #[DataProviderExternal] providers are reported

namespace ExternalProviders\MismatchedDataProviderExternalProvidersReported;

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

final class MyTestCase extends TestCase {
  // error: InvalidArgument "Argument 1 of ExternalProviders\MismatchedDataProviderExternalProvidersReported\MyTestCase::testSomething expects int, string provided by ExternalProviders\MismatchedDataProviderExternalProvidersReported\External::provide():(iterable[pure]<string, array<int, string>>)"
  #[Attributes\DataProviderExternal(External::class, 'provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
