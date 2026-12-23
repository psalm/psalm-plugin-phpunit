<?php

// String-keyed datasets of a #[DataProviderClosure] are reported when #[Depends] passes a value

namespace DataProviderClosure\StringKeyedDatasetsDataProviderClosureReportedDepends;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;
use PHPUnit\Framework\Attributes\Depends;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  // error: InvalidNamedArgument "Cannot use positional argument after named argument in DataProviderClosure\StringKeyedDatasetsDataProviderClosureReportedDepends\MyTestCase::testSecond: PHPUnit appends the return value of a depended-upon test to dataset #[DataProviderClosure]:(list{array{foo: 'foo'}})"
  #[DataProviderClosure(static fn (): iterable => [['foo' => 'foo']])]
  #[Depends('testOne')]
  public function testSecond(string $foo, string $bar): void {
    $this->assertSame($foo, $bar);
  }
}
