<?php

// Missing #[DataProviderExternal] method is reported on the line of its own attribute

namespace ExternalProviders\MissingDataProviderExternalMethodReportedLineOwn;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  #[Attributes\DataProviderExternal(External::class, 'provide')]
  // error: UndefinedMethod "Provider method ExternalProviders\MissingDataProviderExternalMethodReportedLineOwn\External::missing is not defined"
  #[Attributes\DataProviderExternal(External::class, 'missing')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
