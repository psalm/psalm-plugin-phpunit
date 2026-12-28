<?php

// Dependencies on one test that differ only in how the value is cloned pass a single value

namespace Dependencies\DependenciesOneTestDifferOnlyHowValueClonedPassSingle;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  // error: TooFewArguments "Too few arguments for Dependencies\DependenciesOneTestDifferOnlyHowValueClonedPassSingle\MyTestCase::testSecond - expecting at least 2, but saw 1 provided by Dependencies\DependenciesOneTestDifferOnlyHowValueClonedPassSingle\MyTestCase::provide():(iterable<int, list{string}>)"
  #[\PHPUnit\Framework\Attributes\DataProvider('provide')]
  #[\PHPUnit\Framework\Attributes\Depends('testOne')]
  #[\PHPUnit\Framework\Attributes\DependsUsingDeepClone('testOne')]
  #[\PHPUnit\Framework\Attributes\DependsUsingShallowClone('testOne')]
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
