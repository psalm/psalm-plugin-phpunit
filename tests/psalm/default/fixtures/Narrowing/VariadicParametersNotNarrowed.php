<?php

// Variadic parameters are not narrowed

namespace Narrowing\VariadicParametersNotNarrowed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int, string, string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1, 'a', 'b'];
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(mixed $number, mixed ...$names): void {
    $this->assertTrue(true);
    assertType('int', $number);
    assertType('array<array-key, mixed>', $names);
  }
}
