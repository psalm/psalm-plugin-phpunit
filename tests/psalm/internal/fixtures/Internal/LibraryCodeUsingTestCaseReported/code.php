<?php

// Library code using a test case is reported

namespace Internal\LibraryCodeUsingTestCaseReported;

use PHPUnit\Framework\TestCase;

/** @psalm-cli-only */
final class Client
{
  public function send(): void
  {
    // error: InternalClass "Tests\LibraryCodeUsingTestCaseReported\MyTestCase is internal to Tests but called from Internal\LibraryCodeUsingTestCaseReported\Client::send"
    \Tests\LibraryCodeUsingTestCaseReported\MyTestCase::help();
  }
}
