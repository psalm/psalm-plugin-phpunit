<?php

// Library code using a class that only test code with a namespace names is reported

namespace Internal\LibraryCodeUsingClassNamedByTestCodeReported;

final class Client
{
  public function send(): void
  {
    // error: InternalClass "Tests\LibraryCodeUsingClassNamedByTestCodeReported\Helper is internal to Tests but called from Internal\LibraryCodeUsingClassNamedByTestCodeReported\Client::send"
    new \Tests\LibraryCodeUsingClassNamedByTestCodeReported\Helper();
  }
}
