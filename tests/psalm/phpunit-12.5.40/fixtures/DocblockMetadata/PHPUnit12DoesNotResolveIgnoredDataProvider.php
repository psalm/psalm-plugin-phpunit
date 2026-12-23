<?php

// PHPUnit 12 does not resolve an ignored @dataProvider

namespace DocblockMetadata\PHPUnit12DoesNotResolveIgnoredDataProvider;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @dataProvider missing */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @dataProvider docblock tag, use #[DataProvider] or #[DataProviderExternal] instead"
  public function testProvided(int $number): void {
    $this->assertSame(1, $number);
  }
}
