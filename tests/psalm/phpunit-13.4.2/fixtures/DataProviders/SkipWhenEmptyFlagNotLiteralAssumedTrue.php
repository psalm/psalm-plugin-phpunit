<?php

// A skipWhenEmpty flag that is not a literal is assumed true

namespace DataProviders\SkipWhenEmptyFlagNotLiteralAssumedTrue;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  private const SKIP = true;

  /** @psalm-pure */
  public static function none(): array {
    return [];
  }

  #[DataProvider('none', true, self::SKIP)]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
