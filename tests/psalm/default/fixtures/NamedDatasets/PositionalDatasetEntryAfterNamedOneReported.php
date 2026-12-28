<?php

// A positional dataset entry after a named one is reported

namespace NamedDatasets\PositionalDatasetEntryAfterNamedOneReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [
      // error: InvalidNamedArgument "Cannot use positional argument after named argument in a dataset provided by NamedDatasets\PositionalDatasetEntryAfterNamedOneReported\MyTestCase::provide()"
      ['b' => 'x', 0 => 1],
      [0 => 2, 'b' => 'y'],
      // error: InvalidNamedArgument "Cannot use positional argument after named argument in a dataset provided by NamedDatasets\PositionalDatasetEntryAfterNamedOneReported\MyTestCase::provide()"
      ['b' => 'z', '0' => 3],
    ];
  }

  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function generated(): iterable {
    // error: InvalidNamedArgument "Cannot use positional argument after named argument in a dataset provided by NamedDatasets\PositionalDatasetEntryAfterNamedOneReported\MyTestCase::generated()"
    yield ['b' => 'x', 1];
    // error: InvalidNamedArgument "Cannot use positional argument after named argument in a dataset provided by NamedDatasets\PositionalDatasetEntryAfterNamedOneReported\MyTestCase::generated()"
    yield from [['b' => 'y', 2]];
  }

  #[DataProvider('provide')]
  #[DataProvider('generated')]
  public function testSomething(int $a, string $b): void {
    $this->assertNotEmpty($a . $b);
  }

  #[DataProvider('provide')]
  public function testSharingProvider(int $a, string $b): void {
    $this->assertNotEmpty($a . $b);
  }
}
