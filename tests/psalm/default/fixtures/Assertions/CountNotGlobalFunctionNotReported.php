<?php

// count() that is not the global function is not reported

namespace Assertions\CountNotGlobalFunctionNotReported;

use PHPUnit\Framework\TestCase;

use function strlen as count;

final class MyTestCase extends TestCase {
  public function testAliasedCount(): void {
    $this->assertSame(2, count('ab'));
  }
}
