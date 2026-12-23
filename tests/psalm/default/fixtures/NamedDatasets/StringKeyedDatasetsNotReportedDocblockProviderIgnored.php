<?php

// String-keyed datasets are not reported when a docblock provider is ignored next to #[Depends]

namespace NamedDatasets\StringKeyedDatasetsNotReportedDocblockProviderIgnored;

use PHPUnit\Framework\TestCase;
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

  /**
   * @dataProvider provide
   */
  #[Depends('testOne')]
  public function testSecond(string $foo, string $bar): void {
    $this->assertSame($foo, $bar);
  }
}
