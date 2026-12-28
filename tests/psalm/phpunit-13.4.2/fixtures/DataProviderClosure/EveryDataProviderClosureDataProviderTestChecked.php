<?php

// Every #[DataProviderClosure] and #[DataProvider] of a test is checked

namespace DataProviderClosure\EveryDataProviderClosureDataProviderTestChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['not an int']];
  }

  #[DataProviderClosure(static fn (): iterable => [[1]])]
  // error: InvalidArgument "Argument 1 of DataProviderClosure\EveryDataProviderClosureDataProviderTestChecked\MyTestCase::testDouble expects int, 'also not an int' provided by #[DataProviderClosure]:(list{list{'also not an int'}})"
  #[DataProviderClosure(static fn (): iterable => [['also not an int']])]
  // error: InvalidArgument "Argument 1 of DataProviderClosure\EveryDataProviderClosureDataProviderTestChecked\MyTestCase::testDouble expects int, string provided by DataProviderClosure\EveryDataProviderClosureDataProviderTestChecked\MyTestCase::provide():(iterable<int, list{string}>)"
  #[DataProvider('provide')]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}
