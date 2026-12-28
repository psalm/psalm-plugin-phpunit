<?php

// Unknown, already used and missing named parameters are reported

namespace NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{cents: int, nope: string}>
   * @psalm-pure
   */
  public static function unknown(): iterable {
    return [['cents' => 1, 'nope' => 'EUR']];
  }

  /**
   * @return iterable<int, array{0: int, cents: int}>
   * @psalm-pure
   */
  public static function overwriting(): iterable {
    return [[1, 'cents' => 2]];
  }

  /**
   * @return iterable<int, array{cents: int}>
   * @psalm-pure
   */
  public static function missing(): iterable {
    return [['cents' => 1]];
  }

  // error: InvalidNamedArgument "Parameter $nope does not exist on NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::testPrice, provided by NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::unknown():(iterable<int, array{cents: int, nope: string}>)"
  // error: TooFewArguments "Too few arguments for NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::testPrice - parameter $currency is not provided by NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::unknown():(iterable<int, array{cents: int, nope: string}>)"
  #[DataProvider('unknown')]
  // error: InvalidNamedArgument "Parameter $cents has already been used in NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::testPrice, provided by NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::overwriting():(iterable<int, array{0: int, cents: int}>)"
  // error: TooFewArguments "Too few arguments for NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::testPrice - parameter $currency is not provided by NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::overwriting():(iterable<int, array{0: int, cents: int}>)"
  #[DataProvider('overwriting')]
  // error: TooFewArguments "Too few arguments for NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::testPrice - parameter $currency is not provided by NamedDatasets\UnknownAlreadyUsedMissingNamedParametersReported\MyTestCase::missing():(iterable<int, array{cents: int}>)"
  #[DataProvider('missing')]
  public function testPrice(int $cents, string $currency): void {
    $this->assertNotEmpty($currency . $cents);
  }
}
