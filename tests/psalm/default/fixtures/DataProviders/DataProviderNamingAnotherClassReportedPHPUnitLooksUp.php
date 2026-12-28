<?php

// #[DataProvider] naming another class is reported, as PHPUnit looks it up on the test class

namespace DataProviders\DataProviderNamingAnotherClassReportedPHPUnitLooksUp;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  // error: UndefinedMethod "Provider method DataProviders\DataProviderNamingAnotherClassReportedPHPUnitLooksUp\MyTestCase::External::provide is not defined"
  #[Attributes\DataProvider('External::provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
