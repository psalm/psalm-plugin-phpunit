<?php

// Datasets of a #[DataProviderClosure] in a test of a trait are checked

namespace DataProviderClosure\DatasetsDataProviderClosureTestTraitChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

trait DoubleTests {
  // error: InvalidArgument "Argument 1 of DataProviderClosure\DatasetsDataProviderClosureTestTraitChecked\MyTestCase::testDouble expects int, 'not an int' provided by #[DataProviderClosure]:(list{list{'not an int'}})"
  #[DataProviderClosure(static fn (): iterable => [['not an int']])]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}

final class MyTestCase extends TestCase {
  use DoubleTests;
}
