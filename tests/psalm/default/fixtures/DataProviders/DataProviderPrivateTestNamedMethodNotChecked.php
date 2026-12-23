<?php

// The data provider of a private test-named method is not checked

namespace DataProviders\DataProviderPrivateTestNamedMethodNotChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  public static function ints(): array {
    return [[1]];
  }

  #[DataProvider('ints')]
  private function testHelper(string $s): void {
    $this->assertSame('a', $s);
  }

  public function testUses(): void {
    $this->testHelper('a');
  }
}
