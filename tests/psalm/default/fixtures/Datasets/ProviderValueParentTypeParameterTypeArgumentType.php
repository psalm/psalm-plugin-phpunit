<?php

// A provider value that is a parent type of the parameter type is an argument type coercion

namespace Datasets\ProviderValueParentTypeParameterTypeArgumentType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => ['a'];
  }

  /** @param non-empty-string $s */
  // error: ArgumentTypeCoercion "Argument 1 of Datasets\ProviderValueParentTypeParameterTypeArgumentType\MyTestCase::testSomething expects non-empty-string, but parent type string provided by Datasets\ProviderValueParentTypeParameterTypeArgumentType\MyTestCase::provide():(iterable[pure]<string, list{string}>)"
  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertNotSame('', $s);
  }
}
