<?php

namespace Tests\LibraryCodeUsingTestCaseReported;

final class MyTestCase extends \PHPUnit\Framework\TestCase
{
  public function testSomething(): void
  {
    $this->assertTrue(true);
  }

  public static function help(): void {}
}
