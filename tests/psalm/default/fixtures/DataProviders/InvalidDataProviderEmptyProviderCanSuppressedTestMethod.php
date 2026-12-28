<?php

// InvalidDataProvider for an empty provider can be suppressed on the test method

namespace DataProviders\InvalidDataProviderEmptyProviderCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /** @psalm-pure */
  public static function none(): array {
    return [];
  }

  /**
   * @psalm-suppress InvalidDataProvider
   */
  #[DataProvider('none')]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
