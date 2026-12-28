<?php

// Non-public #[DataProviderExternal] provider is reported

namespace ExternalProviders\NonPublicDataProviderExternalProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  protected static function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  // error: InvalidDataProvider "Data provider method ExternalProviders\NonPublicDataProviderExternalProviderReported\External::provide must be public"
  #[Attributes\DataProviderExternal(External::class, 'provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
