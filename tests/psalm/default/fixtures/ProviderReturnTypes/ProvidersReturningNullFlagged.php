<?php

// Providers returning null are flagged

namespace ProviderReturnTypes\ProvidersReturningNullFlagged;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @psalm-pure
   * @return null */ // error: InvalidReturnType "Providers must return iterable<array-key, array<array-key, mixed>>, null provided"
  public static function provide() {
    return null;
  }
  /**
   * @psalm-capabilities read-props
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(): void {}
}
