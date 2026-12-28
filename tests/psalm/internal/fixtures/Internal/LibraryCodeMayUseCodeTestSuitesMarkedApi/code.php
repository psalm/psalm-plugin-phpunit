<?php

// Library code may use the code of the test suites marked @api

namespace Internal\LibraryCodeMayUseCodeTestSuitesMarkedApi;

use PHPUnit\Framework\TestCase;

final class Client
{
  public function send(): void
  {
    new \Tests\LibraryCodeMayUseCodeTestSuitesMarkedApi\Helper();
  }
}
