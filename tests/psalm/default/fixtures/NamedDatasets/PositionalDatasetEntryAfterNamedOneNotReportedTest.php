<?php

// A positional dataset entry after a named one is not reported when the test suppresses it

namespace NamedDatasets\PositionalDatasetEntryAfterNamedOneNotReportedTest;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['b' => 'x', 0 => 1]];
  }

  /**
   * @psalm-suppress InvalidNamedArgument
   */
  #[DataProvider('provide')]
  public function testSomething(int $a, string $b): void {
    $this->assertNotEmpty($a . $b);
  }
}
