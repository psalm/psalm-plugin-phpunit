<?php

// String-keyed datasets are reported when a value dependency is followed by a void one

namespace NamedDatasets\StringKeyedDatasetsReportedValueDependencyFollowedVoid;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

final class MyTestCase extends TestCase {
  public function testValue(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  public function testVoid(): void {
    $this->assertTrue(true);
  }

  /**
   * @return iterable<int, array{foo: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo' => 'foo']];
  }

  // error: InvalidNamedArgument "Cannot use positional argument after named argument in NamedDatasets\StringKeyedDatasetsReportedValueDependencyFollowedVoid\MyTestCase::testSecond: PHPUnit appends the return value of a depended-upon test to dataset NamedDatasets\StringKeyedDatasetsReportedValueDependencyFollowedVoid\MyTestCase::provide():(iterable<int, array{foo: string}>)"
  #[DataProvider('provide')]
  #[Depends('testValue')]
  #[Depends('testVoid')]
  public function testSecond(string $foo, string $bar): void {
    $this->assertSame($foo, $bar);
  }
}
