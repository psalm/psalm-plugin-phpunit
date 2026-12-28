<?php

// String-keyed datasets of a #[DataProviderClosure] are matched to parameters by name

namespace DataProviderClosure\StringKeyedDatasetsDataProviderClosureMatchedParameters;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  // error: InvalidNamedArgument "Parameter $typo does not exist on DataProviderClosure\StringKeyedDatasetsDataProviderClosureMatchedParameters\MyTestCase::testDouble, provided by #[DataProviderClosure]:(list{array{typo: 2, value: 1}})"
  #[DataProviderClosure(static fn (): iterable => [['value' => 1, 'typo' => 2]])]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}
