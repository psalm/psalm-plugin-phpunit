<?php

// Mismatched datasets of a trait test can be suppressed on the trait method

namespace Datasets\MismatchedDatasetsTraitTestCanSuppressedTraitMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

trait CentsTests {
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

final class MyTestCase extends TestCase {
  use CentsTests;
}
