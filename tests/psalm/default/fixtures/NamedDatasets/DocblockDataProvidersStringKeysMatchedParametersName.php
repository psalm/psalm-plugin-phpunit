<?php

// Docblock data providers with string keys are matched to parameters by name

namespace NamedDatasets\DocblockDataProvidersStringKeysMatchedParametersName;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{currency: string, cents: int}>
   * @psalm-pure
   */
  public static function reordered(): iterable {
    return [['currency' => 'EUR', 'cents' => 100]];
  }

  /**
   * @dataProvider reordered
   */
  public function testDocblock(int $cents, string $currency): void {
    $this->assertNotEmpty($currency . $cents);
  }
}
