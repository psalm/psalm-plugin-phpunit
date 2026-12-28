<?php

// DependsExternal on the class sentinel passes no value

namespace Dependencies\DependsExternalClassSentinelPassesNoValue;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DependsExternal;

final class MyTestCase extends TestCase {
  // error: TooFewArguments "Too few arguments for Dependencies\DependsExternalClassSentinelPassesNoValue\MyTestCase::testSecond - expecting at least 2, but saw 1 provided by Dependencies\DependsExternalClassSentinelPassesNoValue\MyTestCase::provide():(iterable<int, list{string}>)"
  #[DataProvider('provide')]
  #[DependsExternal(MyTestCase::class, 'class')]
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
