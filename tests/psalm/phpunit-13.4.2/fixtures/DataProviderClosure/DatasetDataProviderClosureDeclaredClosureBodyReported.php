<?php

// Dataset of a #[DataProviderClosure] declared as a closure with a body is reported

namespace DataProviderClosure\DatasetDataProviderClosureDeclaredClosureBodyReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  // error: InvalidArgument "Argument 1 of DataProviderClosure\DatasetDataProviderClosureDeclaredClosureBodyReported\MyTestCase::testDouble expects int, 'not an int' provided by #[DataProviderClosure]:(list{list{'not an int'}})"
  #[DataProviderClosure(static function (): iterable {
    return [['not an int']];
  })]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}
