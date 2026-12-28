<?php

// Each #[TestWith] next to a #[DataProvider] is reported as ignored

namespace Datasets\EachTestWithNextDataProviderReportedIgnored;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\TestWithJson;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1]];
  }

  #[TestWith(['not an int'])] // error: IgnoredTestWith "PHPUnit ignores #[TestWith] next to a data provider attribute"
  #[DataProvider('provide')]
  #[TestWith([2])] // error: IgnoredTestWith "PHPUnit ignores #[TestWith] next to a data provider attribute"
  // error: IgnoredTestWith "PHPUnit ignores #[TestWithJson] next to a data provider attribute"
  #[TestWithJson('["not an int"]')]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
