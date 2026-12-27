<?php

// String-keyed datasets are not reported when the dependency is in another class on PHPUnit 12.0

namespace NamedDatasets\StringKeyedDatasetsNotReportedDependencyAnotherClass;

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

  #[DataProvider('provide')]
  #[DependsExternal(OtherTestCase::class, 'testOne')]
  public function testSecond(string $foo, string $bar): void {
    $this->assertSame($foo, $bar);
  }
}
