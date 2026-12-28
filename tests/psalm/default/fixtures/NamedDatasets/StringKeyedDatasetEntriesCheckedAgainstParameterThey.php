<?php

// String-keyed dataset entries are checked against the parameter they name

namespace NamedDatasets\StringKeyedDatasetEntriesCheckedAgainstParameterThey;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{currency: int, cents: string}>
   * @psalm-pure
   */
  public static function swapped(): iterable {
    return [['currency' => 1, 'cents' => 'x']];
  }

  /**
   * @return iterable<int, array{a: int, x: bool}>
   * @psalm-pure
   */
  public static function variadic(): iterable {
    return [['a' => 1, 'x' => true]];
  }

  // error: InvalidArgument "Argument 1 ($cents) of NamedDatasets\StringKeyedDatasetEntriesCheckedAgainstParameterThey\MyTestCase::testPrice expects int, string provided by NamedDatasets\StringKeyedDatasetEntriesCheckedAgainstParameterThey\MyTestCase::swapped():(iterable<int, array{cents: string, currency: int}>)"
  // error: InvalidArgument "Argument 2 ($currency) of NamedDatasets\StringKeyedDatasetEntriesCheckedAgainstParameterThey\MyTestCase::testPrice expects string, int provided by NamedDatasets\StringKeyedDatasetEntriesCheckedAgainstParameterThey\MyTestCase::swapped():(iterable<int, array{cents: string, currency: int}>)"
  #[DataProvider('swapped')]
  public function testPrice(int $cents, string $currency): void {
    $this->assertNotEmpty($currency . $cents);
  }

  // error: InvalidArgument "Argument 2 ($x) of NamedDatasets\StringKeyedDatasetEntriesCheckedAgainstParameterThey\MyTestCase::testVariadic expects string, bool provided by NamedDatasets\StringKeyedDatasetEntriesCheckedAgainstParameterThey\MyTestCase::variadic():(iterable<int, array{a: int, x: bool}>)"
  #[DataProvider('variadic')]
  public function testVariadic(int $a, string ...$rest): void {
    $this->assertNotEmpty($a . implode($rest));
  }
}
