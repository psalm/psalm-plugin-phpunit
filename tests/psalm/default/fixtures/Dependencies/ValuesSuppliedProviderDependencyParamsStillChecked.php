<?php

// Values supplied by the provider for dependency params are still checked

namespace Dependencies\ValuesSuppliedProviderDependencyParamsStillChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  public function testOne(): int {
    $this->assertTrue(true);
    return 1;
  }

  // error: InvalidArgument "Argument 2 of Dependencies\ValuesSuppliedProviderDependencyParamsStillChecked\MyTestCase::testSecond expects int, string provided by Dependencies\ValuesSuppliedProviderDependencyParamsStillChecked\MyTestCase::provide():(iterable<int, list{string, string}>)"
  #[Attributes\DataProvider('provide')]
  #[Attributes\Depends('testOne')]
  public function testSecond(string $foo, int $bar): void {
    $this->assertSame($foo, (string) $bar);
  }

  /**
   * @return iterable<int, array{string, string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo', 'bad']];
  }
}
