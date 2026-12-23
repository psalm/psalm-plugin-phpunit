<?php

// Non-static #[DataProviderExternal] provider is reported

namespace ExternalProviders\NonStaticDataProviderExternalProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  // error: InvalidDataProvider "Data provider method ExternalProviders\NonStaticDataProviderExternalProviderReported\External::provide must be static"
  #[Attributes\DataProviderExternal(External::class, 'provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
