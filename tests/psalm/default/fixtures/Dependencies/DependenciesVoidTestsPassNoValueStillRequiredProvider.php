<?php

// Dependencies on void tests pass no value and are still required from the provider

namespace Dependencies\DependenciesVoidTestsPassNoValueStillRequiredProvider;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  public function testOne(): void {
    $this->assertTrue(true);
  }

  // error: TooFewArguments "Too few arguments for Dependencies\DependenciesVoidTestsPassNoValueStillRequiredProvider\MyTestCase::testSecond - expecting at least 2, but saw 1 provided by Dependencies\DependenciesVoidTestsPassNoValueStillRequiredProvider\MyTestCase::provide():(iterable<int, list{string}>)"
  #[Attributes\DataProvider('provide')]
  #[Attributes\Depends('testOne')]
  public function testSecond(string $foo, string $bar): void {
    $this->assertSame($foo, $bar);
  }

  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo']];
  }
}
