<?php

// #[DataProvider] naming another class is reported even if the test class has a method named like the class

namespace DataProviders\DataProviderNamingAnotherClassReportedEvenIfTestClass;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function External() {
    yield [1];
  }

  // error: UndefinedMethod "Provider method DataProviders\DataProviderNamingAnotherClassReportedEvenIfTestClass\MyTestCase::External::provide is not defined"
  #[Attributes\DataProvider('External::provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
