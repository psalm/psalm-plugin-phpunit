<?php

// Invalid provider return type can be suppressed on the provider

namespace ProviderReturnTypes\InvalidProviderReturnTypeCanSuppressedProvider;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @psalm-pure
   * @psalm-suppress InvalidReturnType
   */
  public static function provideCents(): int {
    return 100;
  }

  #[DataProvider('provideCents')]
  public function testCents(int $cents): void {
    $this->assertSame(100, $cents);
  }
}
