<?php

// assertEquals suggestion is only reported at error level 1

namespace Assertions\AssertEqualsSuggestionOnlyReportedErrorLevel1;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  public function testEquals(): void {
    $int = random_int(0, 1);
    assertType('int<0, 1>', $int);
    $this->assertEquals(1, $int);
  }
}
