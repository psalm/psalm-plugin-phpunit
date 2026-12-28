<?php

// A #[DataProviderClosure] argument that is not a literal closure is not checked

namespace DataProviderClosure\DataProviderClosureArgumentNotLiteralClosureNotChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderClosure;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['not an int']];
  }

  #[DataProviderClosure(self::provide(...))]
  public function testDouble(int $value): void {
    $this->assertSame($value * 2, $value + $value);
  }
}
