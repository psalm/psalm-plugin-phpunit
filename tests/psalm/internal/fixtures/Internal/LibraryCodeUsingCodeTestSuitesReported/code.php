<?php

// Library code using the code of the test suites is reported

namespace Internal\LibraryCodeUsingCodeTestSuitesReported;

use PHPUnit\Framework\TestCase;

final class Client
{
  public function send(): void
  {
    // error: InternalClass "Tests\LibraryCodeUsingCodeTestSuitesReported\Helper is internal to Tests but called from Internal\LibraryCodeUsingCodeTestSuitesReported\Client::send"
    new \Tests\LibraryCodeUsingCodeTestSuitesReported\Helper();
  }
}
