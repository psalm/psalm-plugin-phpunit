<?php

// Dependency values still count when a possibly undefined string key is the only key

namespace NamedDatasets\DependencyValuesStillCountPossiblyUndefinedStringKey;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  /**
   * @return iterable<int, array{x?: int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[]];
  }

  // error: TooFewArguments "Too few arguments for NamedDatasets\DependencyValuesStillCountPossiblyUndefinedStringKey\MyTestCase::testSecond - parameter $b is not provided by NamedDatasets\DependencyValuesStillCountPossiblyUndefinedStringKey\MyTestCase::provide():(iterable<int, array{x?: int}>)"
  #[DataProvider('provide')]
  #[Depends('testOne')]
  public function testSecond(int $a, string $b): void {
    $this->assertNotEmpty($a . $b);
  }
}
