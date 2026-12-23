<?php

// Test cases of the global namespace stay part of the API of a library

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  public function testSomething(): void
  {
    $this->assertTrue(true);
  }

  public function helper(): void {}
}
