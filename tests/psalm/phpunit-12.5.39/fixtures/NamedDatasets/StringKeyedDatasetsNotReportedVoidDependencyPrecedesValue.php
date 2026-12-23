<?php

// String-keyed datasets are not reported when a void dependency precedes a value dependency on PHPUnit 12.5.39

namespace NamedDatasets\StringKeyedDatasetsNotReportedVoidDependencyPrecedesValue;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  public function testVoid(): void {
    $this->assertTrue(true);
  }

  public function testValue(): string {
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
  #[Depends('testVoid')]
  #[Depends('testValue')]
  public function testSecond(string $foo, string $bar): void {
    assertType('string', $foo);
    $this->assertSame($foo, $bar);
  }
}
