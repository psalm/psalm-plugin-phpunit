<?php

// A TestDox formatter of a trait used by the test case is used by PHPUnit

namespace DeadCode\TestDoxFormatterTraitUsedTestCaseUsedPHPUnit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDoxFormatter;

trait Describes {
  #[TestDoxFormatter('describe')]
  public function testSomething(): void {
    $this->assertTrue(true);
  }

  /** @psalm-pure */
  public static function describe(): string {
    return 'something';
  }
}

final class MyTestCase extends TestCase {
  use Describes;
}
