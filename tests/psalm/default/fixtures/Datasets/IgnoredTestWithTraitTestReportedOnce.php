<?php

// An ignored #[TestWith] of a trait test is reported once

namespace Datasets\IgnoredTestWithTraitTestReportedOnce;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

trait MyTests {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1]];
  }

  #[DataProvider('provide')]
  #[TestWith([2])] // error: IgnoredTestWith "PHPUnit ignores #[TestWith] next to a data provider attribute"
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}

final class MyTestCase extends TestCase {
  use MyTests;
}

final class MyOtherTestCase extends TestCase {
  use MyTests;
}
