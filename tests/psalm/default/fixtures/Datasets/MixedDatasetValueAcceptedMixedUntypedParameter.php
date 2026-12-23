<?php

// A mixed dataset value is accepted by a mixed or untyped parameter

namespace Datasets\MixedDatasetValueAcceptedMixedUntypedParameter;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return array<array-key, array<array-key, mixed>>
   * @psalm-pure
   */
  public static function provide(): array {
    return [['a', 'b']];
  }

  /** @psalm-suppress MissingParamType */
  #[DataProvider('provide')]
  public function testSomething(mixed $a, $b): void {
    $this->assertNotNull($a);
    $this->assertNotNull($b);
  }
}
