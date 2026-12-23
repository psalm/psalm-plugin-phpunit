<?php

// String-keyed datasets are reported when #[Depends] passes a value

namespace NamedDatasets\StringKeyedDatasetsReportedDependsPassesValue;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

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

  // error: InvalidNamedArgument "Cannot use positional argument after named argument in NamedDatasets\StringKeyedDatasetsReportedDependsPassesValue\MyTestCase::testSecond: PHPUnit appends the return value of a depended-upon test to dataset NamedDatasets\StringKeyedDatasetsReportedDependsPassesValue\MyTestCase::provide():(iterable<int, array{foo: string}>)"
  #[DataProvider('provide')]
  #[Depends('testOne')]
  public function testSecond(string $foo, string $bar): void {
    $this->assertSame($foo, $bar);
  }
}
