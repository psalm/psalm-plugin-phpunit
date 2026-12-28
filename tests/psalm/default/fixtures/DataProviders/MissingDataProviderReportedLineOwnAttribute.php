<?php

// Missing #[DataProvider] is reported on the line of its own attribute

namespace DataProviders\MissingDataProviderReportedLineOwnAttribute;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  // error: UndefinedMethod "Provider method DataProviders\MissingDataProviderReportedLineOwnAttribute\MyTestCase::first is not defined"
  #[\PHPUnit\Framework\Attributes\DataProvider('first')]
  // error: UndefinedMethod "Provider method DataProviders\MissingDataProviderReportedLineOwnAttribute\MyTestCase::second is not defined"
  #[\PHPUnit\Framework\Attributes\DataProvider('second')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
