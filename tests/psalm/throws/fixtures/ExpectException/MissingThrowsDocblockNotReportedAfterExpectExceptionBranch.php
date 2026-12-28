<?php

// MissingThrowsDocblock is not reported after expectException in a branch

namespace ExpectException\MissingThrowsDocblockNotReportedAfterExpectExceptionBranch;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testIf(bool $fail): void {
    if ($fail) {
      $this->expectException(\InvalidArgumentException::class);
    }
    throw new \InvalidArgumentException('boom');
  }

  public function testBothArms(bool $fail): void {
    if ($fail) {
      $this->expectException(\InvalidArgumentException::class);
    } else {
      $this->expectException(\DomainException::class);
    }
    throw new \InvalidArgumentException('boom');
  }

  public function testCatch(): void {
    try {
      $value = 1;
    } catch (\Throwable) {
      $this->expectException(\InvalidArgumentException::class);
    }
    throw new \InvalidArgumentException('boom');
  }
}
