<?php

// Docblock providers of a trait test are resolved relative to the test case, not the trait

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  use Shared\MyTestTrait;
}
