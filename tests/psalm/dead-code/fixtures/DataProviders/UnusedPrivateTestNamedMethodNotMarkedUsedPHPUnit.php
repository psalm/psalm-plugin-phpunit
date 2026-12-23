<?php

// An unused private test-named method is not marked as used by PHPUnit

namespace DataProviders\UnusedPrivateTestNamedMethodNotMarkedUsedPHPUnit;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  // error: UnusedMethod "Cannot find any calls to private method DataProviders\UnusedPrivateTestNamedMethodNotMarkedUsedPHPUnit\MyTestCase::testHelper"
  private function testHelper(): void {
    $this->assertSame(1, 1);
  }

  public function testSomething(): void {
    $this->assertSame(1, 1);
  }
}
