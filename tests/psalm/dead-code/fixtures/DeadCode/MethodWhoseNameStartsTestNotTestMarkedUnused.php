<?php

// A method whose name starts with Test is not a test and is marked as unused

namespace DeadCode\MethodWhoseNameStartsTestNotTestMarkedUnused;

use PHPUnit\Framework\TestCase;

trait Imported
{
  public function first(): void {}
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\MethodWhoseNameStartsTestNotTestMarkedUnused\BaseTestCase::second"
  public function second(): void {}
}

abstract class BaseTestCase extends TestCase
{
  use Imported {
    first as testFirst;
    second as TestSecond;
  }
}

final class MyTestCase extends BaseTestCase
{
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\MethodWhoseNameStartsTestNotTestMarkedUnused\MyTestCase::TestNotRun"
  public function TestNotRun(): void {}
  public function testRun(): void {}
}
