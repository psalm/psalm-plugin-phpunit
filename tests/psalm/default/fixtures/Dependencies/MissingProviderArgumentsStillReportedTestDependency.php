<?php

// Missing provider arguments are still reported when the test has a dependency

namespace Dependencies\MissingProviderArgumentsStillReportedTestDependency;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  // error: TooFewArguments "Too few arguments for Dependencies\MissingProviderArgumentsStillReportedTestDependency\MyTestCase::testSecond - expecting at least 2, but saw 1 provided by Dependencies\MissingProviderArgumentsStillReportedTestDependency\MyTestCase::provide():(iterable<int, list{string}>)"
  #[Attributes\DataProvider('provide')]
  #[Attributes\Depends('testOne')]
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
