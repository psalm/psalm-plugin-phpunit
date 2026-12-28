<?php

// A variadic test parameter typed with a method template accepts the dataset values

namespace Datasets\VariadicTestParameterTypedMethodTemplateAcceptsDataset;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{int, int}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[1, 2]];
  }

  /**
   * @template T
   * @param T ...$values
   */
  #[DataProvider('provide')]
  public function testSomething(mixed ...$values): void {
    $this->assertNotEmpty($values);
  }
}
