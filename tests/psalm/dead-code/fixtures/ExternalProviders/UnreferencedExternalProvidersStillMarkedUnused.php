<?php

// Unreferenced external providers are still marked as unused

namespace ExternalProviders\UnreferencedExternalProvidersStillMarkedUnused;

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

  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  // error: PossiblyUnusedMethod "Cannot find any calls to method ExternalProviders\UnreferencedExternalProvidersStillMarkedUnused\External::other"
  public static function other() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  #[Attributes\DataProviderExternal(External::class, 'provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
