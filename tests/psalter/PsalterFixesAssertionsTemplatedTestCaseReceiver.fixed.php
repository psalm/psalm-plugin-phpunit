<?php

namespace Assertions\PsalterFixesAssertionsTemplatedTestCaseReceiver;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @template T of MyTestCase
   * @param T $testCase
   */
  public function check(MyTestCase $testCase, ?int $value): void {
    $testCase->assertNull($value);
  }
}
