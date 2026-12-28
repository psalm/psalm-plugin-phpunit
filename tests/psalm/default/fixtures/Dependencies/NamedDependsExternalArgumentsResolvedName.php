<?php

// Named DependsExternal arguments are resolved by name

namespace Dependencies\NamedDependsExternalArgumentsResolvedName;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DependsExternal;

final class MyTestCase extends TestCase {
  public function testOne(): void {
    $this->assertTrue(true);
  }

  // error: TooFewArguments "Too few arguments for Dependencies\NamedDependsExternalArgumentsResolvedName\MyTestCase::testSecond - expecting at least 2, but saw 1 provided by Dependencies\NamedDependsExternalArgumentsResolvedName\MyTestCase::provide():(iterable<int, list{string}>)"
  #[DataProvider('provide')]
  #[DependsExternal(methodName: 'testOne', className: MyTestCase::class)]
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
