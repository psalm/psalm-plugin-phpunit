<?php

// An abstract test case may have an empty provider for its subclasses to override

namespace DataProviders\AbstractTestCaseMayHaveEmptyProviderSubclassesOverride;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [];
  }

  #[DataProvider('provide')]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
