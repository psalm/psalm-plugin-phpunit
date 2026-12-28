<?php

// Dataset of a #[DataProviderClosure] that does not match the parameters is reported

namespace DataProviderClosure\DatasetDataProviderClosureDoesNotMatchParameters;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  // error: InvalidArgument "Argument 1 of DataProviderClosure\DatasetDataProviderClosureDoesNotMatchParameters\MyTestCase::testDouble expects int, 'not an int' provided by #[DataProviderClosure]:(list{list{'not an int'}})"
  #[DataProviderClosure(static fn (): iterable => [['not an int']])]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}
