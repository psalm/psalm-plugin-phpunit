<?php

// #[Depends] values are not required from the #[DataProvider]

namespace Dependencies\DependsAttributeValuesNotRequiredDataProviderAttribute;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\DependsExternalUsingDeepClone;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  public function testTwo(): int {
    $this->assertTrue(true);
    return 1;
  }

  #[DataProvider('provide')]
  #[Depends('testOne')]
  #[DependsExternalUsingDeepClone(MyTestCase::class, 'testTwo')]
  public function testSecond(string $foo, string $bar, int $baz): void {
    $this->assertSame($foo, $bar . $baz);
  }

  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo']];
  }
}
