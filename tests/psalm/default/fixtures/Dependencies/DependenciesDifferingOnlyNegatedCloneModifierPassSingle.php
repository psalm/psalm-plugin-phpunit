<?php

// Dependencies differing only by a negated clone modifier pass a single value

namespace Dependencies\DependenciesDifferingOnlyNegatedCloneModifierPassSingle;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  /**
   * @depends testOne
   * @depends !clone testOne
   * @depends !shallowClone testOne
   * @dataProvider provide */ // error: TooFewArguments "Too few arguments for Dependencies\DependenciesDifferingOnlyNegatedCloneModifierPassSingle\MyTestCase::testSecond - expecting at least 2, but saw 1 provided by Dependencies\DependenciesDifferingOnlyNegatedCloneModifierPassSingle\MyTestCase::provide():(iterable<int, list{string}>)"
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
