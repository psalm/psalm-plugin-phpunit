<?php

// Ints provided to a float parameter are not narrowed to int

namespace Narrowing\IntsProvidedFloatParameterNotNarrowedInt;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int, int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1, 2];
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(float $float, int|float $either): void {
    $this->assertTrue(true);
    assertType('float', $float);
    assertType('int', $either);
  }
}
