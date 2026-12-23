<?php

// Variadic params are still checked against provider values when the test has a dependency

namespace Dependencies\VariadicParamsStillCheckedAgainstProviderValuesTest;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  /**
   * @param int ...$values
   */
  // error: InvalidArgument "Argument 1 of Dependencies\VariadicParamsStillCheckedAgainstProviderValuesTest\MyTestCase::testSecond expects int, string provided by Dependencies\VariadicParamsStillCheckedAgainstProviderValuesTest\MyTestCase::provide():(iterable<int, list{string}>)"
  #[Attributes\DataProvider('provide')]
  #[Attributes\Depends('testOne')]
  public function testSecond(int ...$values): void {
    $this->assertNotEmpty($values);
  }

  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['bad']];
  }
}
