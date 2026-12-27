<?php

// A validateArgumentCount flag that is not a literal is assumed false

namespace Datasets\ValidateArgumentCountFlagNotLiteralAssumedFalse;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  private const CHECK = false;

  /**
   * @return iterable<int, array{int, int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1, 2]];
  }

  #[DataProvider('provide', self::CHECK)]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
