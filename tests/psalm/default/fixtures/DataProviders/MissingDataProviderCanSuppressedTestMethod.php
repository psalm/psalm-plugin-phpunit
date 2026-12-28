<?php

// Missing data provider can be suppressed on the test method

namespace DataProviders\MissingDataProviderCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @psalm-suppress UndefinedMethod
   */
  #[DataProvider('provideCents')]
  public function testCents(int $cents): void {
    $this->assertSame(100, $cents);
  }
}
