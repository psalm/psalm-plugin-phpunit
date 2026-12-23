<?php

// Mismatched datasets can be suppressed on the test class

namespace Datasets\MismatchedDatasetsCanSuppressedTestClass;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @psalm-suppress InvalidArgument
 */
final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{string}>
   * @psalm-pure
   */
  public static function provideCents(): iterable {
    yield 'one euro' => ['100'];
  }

  #[DataProvider('provideCents')]
  public function testCents(int $cents): void {
    $this->assertSame(100, $cents);
  }
}
