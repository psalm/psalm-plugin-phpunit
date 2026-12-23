<?php

// Missing @dataProvider is reported on the line of the tag

namespace DataProviders\MissingDataProviderReportedLineTag;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @param mixed $int
   * @return void
   * @dataProvider provide */ // error: UndefinedMethod "Provider method DataProviders\MissingDataProviderReportedLineTag\MyTestCase::provide is not defined"
  public function testSomething($int) {
    $this->assertEquals(1, $int);
  }
}
