<?php

// Named dataset keys that cannot be checked precisely are not reported

namespace NamedDatasets\NamedDatasetKeysCannotCheckedPreciselyNotReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

trait HasPriceTest {
  #[DataProvider('prices')]
  public function testTraitPrice(int $cents, string $currency): void {
    $this->assertNotEmpty($currency . $cents);
  }
}

final class MyTestCase extends TestCase {
  use HasPriceTest;

  /**
   * @return iterable<int, array{cents: int, currency: string}>
   * @psalm-pure
   */
  public static function prices(): iterable {
    return [['cents' => 100, 'currency' => 'EUR']];
  }

  /**
   * @return iterable<int, array{a: int, ...<string, int>}>
   * @psalm-pure
   */
  public static function unsealed(): iterable {
    return [['a' => 1, 'b' => 2]];
  }

  /**
   * @return iterable<int, array<string, int>>
   * @psalm-pure
   */
  public static function generic(): iterable {
    return [['a' => 1, 'b' => 2]];
  }

  #[DataProvider('unsealed')]
  #[DataProvider('generic')]
  public function testUnsealed(int $a, int $b): void {
    $this->assertNotSame($a, $b);
  }
}
