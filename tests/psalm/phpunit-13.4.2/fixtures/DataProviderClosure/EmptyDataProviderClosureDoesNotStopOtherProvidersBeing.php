<?php

// An empty #[DataProviderClosure] does not stop the other providers from being checked

namespace DataProviderClosure\EmptyDataProviderClosureDoesNotStopOtherProvidersBeing;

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

  #[DataProviderClosure(static fn (): iterable => [])]
  #[DataProviderClosure(static fn (): iterable => [[1]])]
  // error: InvalidArgument "Argument 1 of DataProviderClosure\EmptyDataProviderClosureDoesNotStopOtherProvidersBeing\MyTestCase::testDouble expects int, string provided by DataProviderClosure\EmptyDataProviderClosureDoesNotStopOtherProvidersBeing\MyTestCase::provide():(iterable<int, list{string}>)"
  #[DataProvider('provide')]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}
