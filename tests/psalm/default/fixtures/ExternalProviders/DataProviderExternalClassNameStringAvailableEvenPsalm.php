<?php

// #[DataProviderExternal] with a class name string is available even when Psalm is asked to analyze single test case

namespace ExternalProviders\DataProviderExternalClassNameStringAvailableEvenPsalm;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderExternal;

final class MyTestCase extends TestCase {
  // error: ArgumentTypeCoercion "Argument 1 of PHPUnit\Framework\Attributes\DataProviderExternal::__construct expects class-string, but parent type 'ExternalProviders\\DataProviderExternalClassNameStringAvailableEvenPsalm\\External' provided"
  #[DataProviderExternal('ExternalProviders\DataProviderExternalClassNameStringAvailableEvenPsalm\External', 'provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
