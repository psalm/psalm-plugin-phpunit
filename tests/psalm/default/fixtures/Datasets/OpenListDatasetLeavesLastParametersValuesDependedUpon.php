<?php

// An open list dataset leaves the last parameters to the values of depended-upon tests

namespace Datasets\OpenListDatasetLeavesLastParametersValuesDependedUpon;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

final class MyTestCase extends TestCase {
  public function testOne(): int {
    $this->assertTrue(true);
    return 1;
  }

  /**
   * @return iterable<string, non-empty-list<string>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => ['a', 'b'];
  }

  #[DataProvider('provide')]
  #[Depends('testOne')]
  public function testSecond(string $a, string $b, int $one): void {
    $this->assertSame($a . $b, (string) $one);
  }
}
