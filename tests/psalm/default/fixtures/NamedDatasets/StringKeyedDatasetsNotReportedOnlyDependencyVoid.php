<?php

// String-keyed datasets are not reported when the only dependency is void

namespace NamedDatasets\StringKeyedDatasetsNotReportedOnlyDependencyVoid;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

final class MyTestCase extends TestCase {
  public function testOne(): void {
    $this->assertTrue(true);
  }

  /**
   * @return iterable<int, array{foo: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo' => 'foo']];
  }

  #[DataProvider('provide')]
  #[Depends('testOne')]
  public function testSecond(string $foo): void {
    $this->assertSame('foo', $foo);
  }
}
