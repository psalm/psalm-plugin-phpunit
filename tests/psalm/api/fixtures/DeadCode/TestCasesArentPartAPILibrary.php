<?php

// Test cases aren't part of the API of a library

namespace DeadCode\TestCasesArentPartAPILibrary;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  public function testSomething(): void
  {
    $this->assertTrue(true);
  }

  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\TestCasesArentPartAPILibrary\MyTestCase::helper"
  public function helper(): void {}
}
