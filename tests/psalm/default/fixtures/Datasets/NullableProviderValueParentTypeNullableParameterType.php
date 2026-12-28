<?php

// A nullable provider value that is a parent type of the nullable parameter type is an argument type coercion

namespace Datasets\NullableProviderValueParentTypeNullableParameterType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{null|string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => [null];
  }

  /** @param ?non-empty-string $s */
  // error: ArgumentTypeCoercion "Argument 1 of Datasets\NullableProviderValueParentTypeNullableParameterType\MyTestCase::testSomething expects non-empty-string|null, but parent type null|string provided by Datasets\NullableProviderValueParentTypeNullableParameterType\MyTestCase::provide():(iterable[pure]<string, list{null|string}>)"
  #[DataProvider('provide')]
  public function testSomething(?string $s): void {
    $this->assertNull($s);
  }
}
