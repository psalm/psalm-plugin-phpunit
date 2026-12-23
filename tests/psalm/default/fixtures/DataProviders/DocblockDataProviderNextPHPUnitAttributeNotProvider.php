<?php

// Docblock data provider next to a PHPUnit attribute that is not a provider is not resolved

namespace DataProviders\DocblockDataProviderNextPHPUnitAttributeNotProvider;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Group;

final class MyTestCase extends TestCase {
  /**
   * @dataProvider provideCents
   */
  #[Group('money')]
  public function testCents(int $cents = 100): void {
    $this->assertSame(100, $cents);
  }
}
