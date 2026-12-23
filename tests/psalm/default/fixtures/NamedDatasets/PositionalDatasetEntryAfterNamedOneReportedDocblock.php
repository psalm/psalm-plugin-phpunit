<?php

// A positional dataset entry after a named one is reported for docblock providers

namespace NamedDatasets\PositionalDatasetEntryAfterNamedOneReportedDocblock;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    // error: InvalidNamedArgument "Cannot use positional argument after named argument in a dataset provided by NamedDatasets\PositionalDatasetEntryAfterNamedOneReportedDocblock\MyTestCase::provide()"
    return [['b' => 'x', 0 => 1]];
  }

  /**
   * @dataProvider provide
   */
  public function testSomething(int $a, string $b): void {
    $this->assertNotEmpty($a . $b);
  }
}
