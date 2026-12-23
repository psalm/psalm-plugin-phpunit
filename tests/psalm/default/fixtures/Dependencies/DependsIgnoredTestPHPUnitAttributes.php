<?php

// @depends is ignored when the test has PHPUnit attributes

namespace Dependencies\DependsIgnoredTestPHPUnitAttributes;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  /**
   * @depends testOne
   */
  // error: TooFewArguments "Too few arguments for Dependencies\DependsIgnoredTestPHPUnitAttributes\MyTestCase::testSecond - expecting at least 2, but saw 1 provided by Dependencies\DependsIgnoredTestPHPUnitAttributes\MyTestCase::provide():(iterable<int, list{string}>)"
  #[DataProvider('provide')]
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
