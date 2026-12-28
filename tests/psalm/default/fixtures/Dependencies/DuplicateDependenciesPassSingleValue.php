<?php

// Duplicate dependencies pass a single value

namespace Dependencies\DuplicateDependenciesPassSingleValue;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  // error: TooFewArguments "Too few arguments for Dependencies\DuplicateDependenciesPassSingleValue\MyTestCase::testSecond - expecting at least 2, but saw 1 provided by Dependencies\DuplicateDependenciesPassSingleValue\MyTestCase::provide():(iterable<int, list{string}>)"
  #[DataProvider('provide')]
  #[Depends('testOne')]
  #[Depends('testOne')]
  public function testSecond(string $foo, string $baz, string $bar): void {
    $this->assertSame($foo, $bar . $baz);
  }

  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo']];
  }
}
