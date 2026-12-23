<?php

// PHPUnit 12 leaves Psalm and other docblock tags alone

namespace DocblockMetadata\PHPUnit12LeavesPsalmOtherDocblockTagsAlone;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @param int $number
   * @return void
   * @throws \RuntimeException
   * @Test
   * @testing
   */
  public function testSomething(int $number): void {
    $this->assertTrue(true);
  }
}
