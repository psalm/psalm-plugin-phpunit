<?php

// An open list dataset leaves optional parameters after the dependency params unchecked

namespace Datasets\OpenListDatasetLeavesOptionalParametersAfterDependency;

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
    yield 'x' => ['a'];
  }

  #[DataProvider('provide')]
  #[Depends('testOne')]
  public function testSecond(string $a, int $one, bool $unused = false): void {
    $this->assertSame($a, (string) $one);
    $this->assertFalse($unused);
  }
}
