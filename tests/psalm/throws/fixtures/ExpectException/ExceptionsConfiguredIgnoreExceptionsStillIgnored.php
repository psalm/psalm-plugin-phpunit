<?php

// Exceptions configured in ignoreExceptions are still ignored

namespace ExpectException\ExceptionsConfiguredIgnoreExceptionsStillIgnored;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testIgnoredByUser(): void {
    $this->assertTrue(true);
    throw new \UnderflowException('boom');
  }

  /** @psalm-pure */
  public function testNotIgnored(): void {
    // error: MissingThrowsDocblock "RuntimeException is thrown but not caught - please either catch or add a @throws annotation"
    throw new \RuntimeException('boom');
  }
}
