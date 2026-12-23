<?php

// Test code may use the test code of another namespace

namespace Internal\TestCodeMayUseTestCodeAnotherNamespace;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  public function testSomething(): void
  {
    (new \Fixtures\Helper())->help();
    $this->assertTrue(true);
  }
}
