<?php

// Test parameters are narrowed by the names of a string-keyed dataset

namespace Narrowing\TestParametersNarrowedNamesStringKeyedDataset;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{label: string, cents: int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'dataset' => ['label' => 'a', 'cents' => 100];
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(mixed $cents, mixed $label): void {
    $this->assertTrue(true);
    assertType('int', $cents);
    assertType('string', $label);
  }
}
