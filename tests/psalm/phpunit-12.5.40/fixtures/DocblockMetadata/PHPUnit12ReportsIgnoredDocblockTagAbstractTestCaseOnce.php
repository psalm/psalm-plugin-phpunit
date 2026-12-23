<?php

// PHPUnit 12 reports an ignored docblock tag of an abstract test case once

namespace DocblockMetadata\PHPUnit12ReportsIgnoredDocblockTagAbstractTestCaseOnce;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  /**
   * @before */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @before docblock tag, use #[Before] instead"
  public function prepare(): void {
    $this->assertTrue(true);
  }
}

final class FirstTestCase extends BaseTestCase {
}

final class SecondTestCase extends BaseTestCase {
}
