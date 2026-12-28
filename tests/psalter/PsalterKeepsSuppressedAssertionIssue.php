<?php

// Psalter keeps a suppressed assertion issue

namespace Assertions\PsalterKeepsSuppressedAssertionIssue;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @psalm-suppress UnspecificEqualsAssertion
   */
  public function testSuppressed(): void {
    $int = random_int(0, 1);
    $this->assertEquals(1, $int);
  }
}
