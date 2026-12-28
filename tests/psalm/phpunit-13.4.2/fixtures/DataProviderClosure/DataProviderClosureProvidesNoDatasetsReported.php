<?php

// A #[DataProviderClosure] that provides no datasets is reported

namespace DataProviderClosure\DataProviderClosureProvidesNoDatasetsReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  // error: InvalidDataProvider "#[DataProviderClosure] provides no datasets for DataProviderClosure\DataProviderClosureProvidesNoDatasetsReported\MyTestCase::testSomething"
  #[DataProviderClosure(static fn (): iterable => [])]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
