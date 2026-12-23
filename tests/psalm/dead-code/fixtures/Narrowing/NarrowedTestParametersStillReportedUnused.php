<?php

// Narrowed test parameters are still reported as unused

namespace Narrowing\NarrowedTestParametersStillReportedUnused;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int, int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1, 2];
  }

  #[Attributes\DataProvider('provide')]
  // error: UnusedParam "Param #2 is never referenced in this method"
  public function testSomething(mixed $number, mixed $unused): void {
    /** @psalm-check-type-exact $unused = int */
    $this->assertSame(1, $number);
  }
}
