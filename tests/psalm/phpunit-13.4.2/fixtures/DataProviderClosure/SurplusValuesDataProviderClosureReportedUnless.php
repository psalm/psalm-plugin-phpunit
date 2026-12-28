<?php

// Surplus values of a #[DataProviderClosure] are reported unless validateArgumentCount is false

namespace DataProviderClosure\SurplusValuesDataProviderClosureReportedUnless;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  // error: TooManyArguments "Too many arguments for DataProviderClosure\SurplusValuesDataProviderClosureReportedUnless\MyTestCase::testValidated - expecting 1 but saw 2 provided by #[DataProviderClosure]:(list{list{1, 2}})"
  #[DataProviderClosure(static fn (): iterable => [[1, 2]])]
  public function testValidated(int $value): void {
    $this->assertSame(1, $value);
  }

  #[DataProviderClosure(static fn (): iterable => [[1, 2]], false)]
  public function testNotValidated(int $value): void {
    $this->assertSame(1, $value);
  }
}
