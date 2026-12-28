<?php

// Test parameters are narrowed to the types of a #[DataProvider] list shape

namespace Narrowing\TestParametersNarrowedTypesDataProviderListShape;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{int, non-empty-string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'dataset' => [1, 'a'];
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(mixed $count, mixed $name): void {
    $this->assertTrue(true);
    assertType('int', $count);
    assertType('non-empty-string', $name);
  }
}
