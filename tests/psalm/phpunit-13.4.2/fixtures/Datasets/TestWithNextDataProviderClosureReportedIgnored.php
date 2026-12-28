<?php

// #[TestWith] next to a #[DataProviderClosure] is reported as ignored

namespace Datasets\TestWithNextDataProviderClosureReportedIgnored;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;
use PHPUnit\Framework\Attributes\TestWith;

final class MyTestCase extends TestCase {
  #[DataProviderClosure(static fn (): iterable => [[1]])]
  #[TestWith(['not an int'])] // error: IgnoredTestWith "PHPUnit ignores #[TestWith] next to a data provider attribute"
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
