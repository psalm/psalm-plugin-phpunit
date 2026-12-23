<?php

// Mismatched datasets of a #[DataProviderClosure] can be suppressed on the test method

namespace DataProviderClosure\MismatchedDatasetsDataProviderClosureCanSuppressedTest;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  /**
   * @psalm-suppress InvalidArgument
   */
  #[DataProviderClosure(static fn (): iterable => [['not an int']])]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}
