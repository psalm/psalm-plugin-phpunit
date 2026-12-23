<?php

// Missing #[DataProviderExternal] class is reported once by Psalm

namespace ExternalProviders\MissingDataProviderExternalClassReportedOncePsalm;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  // error: UndefinedClass "Class, interface or enum named ExternalProviders\MissingDataProviderExternalClassReportedOncePsalm\Missing does not exist"
  #[Attributes\DataProviderExternal(Missing::class, 'provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
