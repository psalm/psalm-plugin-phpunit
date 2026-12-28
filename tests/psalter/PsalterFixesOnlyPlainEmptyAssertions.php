<?php

// Psalter fixes only the plain empty assertions

namespace Assertions\PsalterFixesOnlyPlainEmptyAssertions;

use PHPUnit\Framework\TestCase;

trait Asserting {
  public function inTrait(bool $flag): void {
    self::assertEmpty($flag);
  }
}

final class MyTestCase extends TestCase {
  use Asserting;

  public function check(MyTestCase|Helper $union, ?MyTestCase $nullable, bool $maybe, bool $suppressed, bool $changing, bool $flag): void {
    $union->assertEmpty($maybe);
    $nullable?->assertEmpty($maybe);
    /** @psalm-suppress UnspecificEmptyAssertion */
    self::assertEmpty($suppressed);
    $value = $changing;
    for ($i = 0; $i < 3; $i++) {
      self::assertEmpty($value);
      $value = $i;
    }
    self::assertEmpty($flag);
  }
}

final class Helper {
  public static function assertEmpty(mixed $actual): void { echo 1; }
}
