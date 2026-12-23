<?php

// A mixed dataset value is a mixed argument

namespace Datasets\MixedDatasetValueMixedArgument;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return array<array-key, array<array-key, mixed>>
   * @psalm-pure
   */
  public static function provide(): array {
    return [['a']];
  }

  // error: MixedArgument "Argument 1 of Datasets\MixedDatasetValueMixedArgument\MyTestCase::testSomething cannot be mixed, expecting string provided by Datasets\MixedDatasetValueMixedArgument\MyTestCase::provide():(array<array-key, array<array-key, mixed>>)"
  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertSame('a', $s);
  }
}
