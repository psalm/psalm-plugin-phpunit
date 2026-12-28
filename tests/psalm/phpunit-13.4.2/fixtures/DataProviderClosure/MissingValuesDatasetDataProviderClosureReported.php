<?php

// Missing values in a dataset of a #[DataProviderClosure] are reported

namespace DataProviderClosure\MissingValuesDatasetDataProviderClosureReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  // error: TooFewArguments "Too few arguments for DataProviderClosure\MissingValuesDatasetDataProviderClosureReported\MyTestCase::testSum - expecting at least 2, but saw 1 provided by #[DataProviderClosure]:(list{list{1}})"
  #[DataProviderClosure(static fn (): iterable => [[1]])]
  public function testSum(int $a, int $b): void {
    $this->assertSame($a + $b, $b + $a);
  }
}
