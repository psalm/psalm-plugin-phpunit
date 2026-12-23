<?php

// A positional entry after a named one in a #[DataProviderClosure] dataset is reported

namespace DataProviderClosure\PositionalEntryAfterNamedOneDataProviderClosureDataset;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  // error: InvalidNamedArgument "Cannot use positional argument after named argument in a dataset provided by #[DataProviderClosure]"
  #[DataProviderClosure(static fn (): iterable => [['b' => 2, 0 => 1]])]
  public function testFoo(int $a, int $b): void {
    $this->assertSame($a, $b);
  }
}
