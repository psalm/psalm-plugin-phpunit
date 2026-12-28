<?php

// String-keyed datasets are matched to parameters by name

namespace NamedDatasets\StringKeyedDatasetsMatchedParametersName;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{cents: int, currency: string}>
   * @psalm-pure
   */
  public static function prices(): iterable {
    return [['cents' => 100, 'currency' => 'EUR']];
  }

  /**
   * @return iterable<int, array{currency: string, cents: int}>
   * @psalm-pure
   */
  public static function reordered(): iterable {
    return [['currency' => 'EUR', 'cents' => 100]];
  }

  /**
   * @return iterable<int, array{b: int}>
   * @psalm-pure
   */
  public static function skippingDefault(): iterable {
    return [['b' => 3]];
  }

  /**
   * @return iterable<int, array{0: int, currency: string}>
   * @psalm-pure
   */
  public static function mixed(): iterable {
    return [[100, 'currency' => 'EUR']];
  }

  /**
   * @return iterable<int, array{a: int, x: string}>
   * @psalm-pure
   */
  public static function variadic(): iterable {
    return [['a' => 1, 'x' => 'foo']];
  }

  #[DataProvider('prices')]
  #[DataProvider('reordered')]
  #[DataProvider('mixed')]
  public function testPrice(int $cents, string $currency): void {
    $this->assertNotEmpty($currency . $cents);
  }

  #[DataProvider('skippingDefault')]
  public function testDefaults(string $a = 'x', int $b = 2): void {
    $this->assertNotEmpty($a . $b);
  }

  #[DataProvider('variadic')]
  public function testVariadic(int $a, string ...$rest): void {
    $this->assertNotEmpty($a . implode($rest));
  }
}
