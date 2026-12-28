<?php

// Missing data provider is reported

namespace DataProviders\MissingDataProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @param mixed $int
   * @return void
   */
  // error: UndefinedMethod "Provider method DataProviders\MissingDataProviderReported\MyTestCase::provide is not defined"
  #[Attributes\DataProvider('provide')]
  public function testSomething($int) {
    $this->assertEquals(1, $int);
  }
}
