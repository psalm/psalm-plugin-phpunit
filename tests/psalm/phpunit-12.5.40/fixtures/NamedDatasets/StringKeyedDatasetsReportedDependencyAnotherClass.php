<?php

// String-keyed datasets are reported when the dependency is in another class on PHPUnit 12.5.40

namespace NamedDatasets\StringKeyedDatasetsReportedDependencyAnotherClass;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DependsExternal;

final class OtherTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }
}

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{foo: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo' => 'foo']];
  }

  // error: InvalidNamedArgument "Cannot use positional argument after named argument in NamedDatasets\StringKeyedDatasetsReportedDependencyAnotherClass\MyTestCase::testSecond: PHPUnit appends the return value of a depended-upon test to dataset NamedDatasets\StringKeyedDatasetsReportedDependencyAnotherClass\MyTestCase::provide():(iterable<int, array{foo: string}>)"
  #[DataProvider('provide')]
  #[DependsExternal(OtherTestCase::class, 'testOne')]
  public function testSecond(string $foo, string $bar): void {
    $this->assertSame($foo, $bar);
  }
}
