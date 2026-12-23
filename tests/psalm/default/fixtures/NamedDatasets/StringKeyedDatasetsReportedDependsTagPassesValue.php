<?php

// String-keyed datasets are reported when @depends passes a value

namespace NamedDatasets\StringKeyedDatasetsReportedDependsTagPassesValue;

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
   * @depends testOne
   * @dataProvider provide */ // error: InvalidNamedArgument "Cannot use positional argument after named argument in NamedDatasets\StringKeyedDatasetsReportedDependsTagPassesValue\MyTestCase::testSecond: PHPUnit appends the return value of a depended-upon test to dataset NamedDatasets\StringKeyedDatasetsReportedDependsTagPassesValue\MyTestCase::provide():(iterable<int, array{foo: string}>)"
  public function testSecond(string $foo, string $bar): void {
    $this->assertSame($foo, $bar);
  }
}
