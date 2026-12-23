<?php

// Test parameters are narrowed to the union of the types of several providers

namespace Narrowing\TestParametersNarrowedUnionTypesSeveralProviders;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function ints(): iterable {
    yield [1];
  }

  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  public static function strings(): iterable {
    yield ['a'];
  }

  #[Attributes\DataProvider('ints')]
  #[Attributes\DataProvider('strings')]
  public function testSomething(mixed $value): void {
    $this->assertTrue(true);
    assertType('int|string', $value);
  }
}
