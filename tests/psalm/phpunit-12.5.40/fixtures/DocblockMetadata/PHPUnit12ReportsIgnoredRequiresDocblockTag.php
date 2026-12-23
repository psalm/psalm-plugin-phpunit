<?php

// PHPUnit 12 reports an ignored @requires docblock tag

namespace DocblockMetadata\PHPUnit12ReportsIgnoredRequiresDocblockTag;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @psalm-pure
   * @return int
   */
  public static function helper(): int {
    return 1;
  }

  /**
   * @requires PHP 8.0 */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @requires docblock tag, use #[RequiresPhp], #[RequiresPhpExtension], #[RequiresOperatingSystem] or another #[Requires*] instead"
  public function testHelper(): void {
    $this->assertSame(1, self::helper());
  }
}
