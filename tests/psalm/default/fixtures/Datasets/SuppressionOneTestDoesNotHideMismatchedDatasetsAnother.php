<?php

// A suppression on one test does not hide the mismatched datasets of another

namespace Datasets\SuppressionOneTestDoesNotHideMismatchedDatasetsAnother;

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

  // error: InvalidArgument "Argument 1 of Datasets\SuppressionOneTestDoesNotHideMismatchedDatasetsAnother\MyTestCase::testPositiveCents expects int, string provided by Datasets\SuppressionOneTestDoesNotHideMismatchedDatasetsAnother\MyTestCase::providecents():(iterable[pure]<string, list{string}>)"
  #[DataProvider('provideCents')]
  public function testPositiveCents(int $cents): void {
    $this->assertGreaterThan(0, $cents);
  }
}
