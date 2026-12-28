<?php

// count() declared in the test namespace is not reported

namespace Assertions\CountDeclaredTestNamespaceNotReported;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
function count(string $text): int {
  return strlen($text);
}

final class MyTestCase extends TestCase {
  public function testNamespacedCount(): void {
    $this->assertSame(2, count('ab'));
  }
}
