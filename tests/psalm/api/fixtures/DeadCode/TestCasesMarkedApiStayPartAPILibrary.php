<?php

// Test cases marked @api stay part of the API of a library

namespace DeadCode\TestCasesMarkedApiStayPartAPILibrary;

use PHPUnit\Framework\TestCase;

/** @api */
class LogTestCase extends TestCase
{
  protected function getRecord(): void {}
}
