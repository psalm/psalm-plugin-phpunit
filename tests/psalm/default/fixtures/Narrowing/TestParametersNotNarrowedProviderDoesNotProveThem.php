<?php

// Test parameters are not narrowed when a provider does not prove them

namespace Narrowing\TestParametersNotNarrowedProviderDoesNotProveThem;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function positional(): iterable {
    yield [1];
  }

  /**
   * @return iterable<int, array{5: string}>
   * @psalm-pure
   */
  public static function renumbered(): iterable {
    yield [5 => 'a'];
  }

  #[Attributes\DataProvider('positional')]
  #[Attributes\DataProvider('renumbered')]
  public function testSomething(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }
}
