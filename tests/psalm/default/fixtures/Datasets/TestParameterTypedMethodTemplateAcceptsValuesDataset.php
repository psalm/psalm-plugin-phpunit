<?php

// A test parameter typed with a method template accepts the values of a dataset of unknown length

namespace Datasets\TestParameterTypedMethodTemplateAcceptsValuesDataset;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return array<int, array<int, int>>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[1], [2]];
  }

  /**
   * @template T
   * @param T $a
   */
  #[DataProvider('provide')]
  public function testSomething(mixed $a): void {
    $this->assertNotSame(0, $a);
  }
}
