<?php

// Providers that may provide a dataset are not reported as empty

namespace ProviderReturnTypes\ProvidersMayProvideDatasetNotReportedEmpty;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /** @psalm-pure */
  public static function branches(): array {
    if (PHP_INT_SIZE === 8) {
      return [];
    }

    return [[1]];
  }

  /**
   * @return \Generator<int, array{int}>
   * @psalm-pure
   */
  public static function generator(): \Generator {
    if (PHP_INT_SIZE === 8) {
      return;
    }

    yield [1];
  }

  #[DataProvider('branches')]
  public function testBranches(int $value): void {
    $this->assertSame(1, $value);
  }

  #[DataProvider('generator')]
  public function testGenerator(int $value): void {
    $this->assertSame(1, $value);
  }
}
