<?php

// Missing dataset values can be suppressed on the test method

namespace Datasets\MissingDatasetValuesCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{int}>
   * @psalm-pure
   */
  public static function provideCents(): iterable {
    yield 'one euro' => [100];
  }

  /**
   * @psalm-suppress TooFewArguments
   */
  #[DataProvider('provideCents')]
  public function testCents(int $cents, string $currency): void {
    $this->assertSame('100 EUR', $cents . ' ' . $currency);
  }
}
