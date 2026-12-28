<?php

// Dataset of a #[DataProviderClosure] that matches the parameters is allowed

namespace DataProviderClosure\DatasetDataProviderClosureMatchesParametersAllowed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  #[DataProviderClosure(static fn (): iterable => [[1], 'named' => [2]])]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}
