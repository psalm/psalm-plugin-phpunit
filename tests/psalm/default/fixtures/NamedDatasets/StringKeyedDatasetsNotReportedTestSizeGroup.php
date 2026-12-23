<?php

// String-keyed datasets are not reported when the test has a size group

namespace NamedDatasets\StringKeyedDatasetsNotReportedTestSizeGroup;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  /**
   * @return iterable<int, array{foo: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo' => 'foo']];
  }

  /**
   * @dataProvider provide
   * @depends testOne
   * @group small
   */
  public function testSecond(string $foo, string $bar): void {
    $this->assertSame($foo, $bar);
  }
}
