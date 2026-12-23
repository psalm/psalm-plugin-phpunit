<?php

// @depends values are not required from the @dataProvider

namespace Dependencies\DependsValuesNotRequiredDataProvider;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  /**
   * @dataProvider provide
   * @depends testOne
   */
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
