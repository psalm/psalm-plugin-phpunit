<?php

// TestDox formatters are used by PHPUnit

namespace DeadCode\TestDoxFormattersUsedPHPUnit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDoxFormatter;
use PHPUnit\Framework\Attributes\TestDoxFormatterExternal;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  public static function amounts(): array {
    return [[1]];
  }

  #[DataProvider('amounts')]
  #[TestDoxFormatter('describe')]
  public function testOwnFormatter(int $cents): void {
    $this->assertSame(1, $cents);
  }

  /** @psalm-pure */
  public static function describe(int $cents): string {
    return 'amount ' . $cents;
  }

  #[DataProvider('amounts')]
  #[TestDoxFormatterExternal(Formatter::class, 'format')]
  public function testExternalFormatter(int $cents): void {
    $this->assertSame(1, $cents);
  }

  /** @psalm-pure */
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\TestDoxFormattersUsedPHPUnit\MyTestCase::unused"
  public static function unused(int $cents): string {
    return 'amount ' . $cents;
  }
}

/** @psalm-pure */
final class Formatter {
  /** @psalm-pure */
  public static function format(int $cents): string {
    return 'amount ' . $cents;
  }
}
