<?php

// Non-static data provider of an inherited test is reported once

namespace DataProviders\NonStaticDataProviderInheritedTestReportedOnce;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public function provide() {
    yield [1];
  }

  // error: InvalidDataProvider "Data provider method DataProviders\NonStaticDataProviderInheritedTestReportedOnce\BaseTestCase::provide must be static"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class MyTestCase extends BaseTestCase {}
