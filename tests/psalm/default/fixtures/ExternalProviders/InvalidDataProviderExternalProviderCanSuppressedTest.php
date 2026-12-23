<?php

// Invalid #[DataProviderExternal] provider can be suppressed on the test method

namespace ExternalProviders\InvalidDataProviderExternalProviderCanSuppressedTest;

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
  /**
   * @psalm-suppress InvalidDataProvider
   */
  #[Attributes\DataProviderExternal(External::class, 'provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
