<?php

// Mismatched datasets can be suppressed on the test method

namespace Datasets\MismatchedDatasetsCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{string}>
   * @psalm-pure
   */
  public static function provideCents(): iterable {
    yield 'one euro' => ['100'];
  }

  /**
   * @psalm-suppress InvalidArgument
   */
  #[DataProvider('provideCents')]
  public function testCents(int $cents): void {
    $this->assertSame(100, $cents);
  }
}
