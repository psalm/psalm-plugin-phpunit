<?php

// A #[DataProviderClosure] that does not return an iterable is reported

namespace DataProviderClosure\DataProviderClosureDoesNotReturnIterableReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  // error: InvalidReturnType "Providers must return iterable<array-key, array<array-key, mixed>>, 1 provided"
  #[DataProviderClosure(static fn (): int => 1)]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}
