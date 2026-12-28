<?php

// Test parameters are not narrowed when a provider cannot be read

namespace Narrowing\TestParametersNotNarrowedProviderCannotRead;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  private const STRINGS = 'strings';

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
  #[Attributes\DataProvider(self::STRINGS)]
  public function testConstantProvider(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }

  #[Attributes\DataProvider('ints')]
  #[Attributes\DataProviderExternal(MyTestCase::class, self::STRINGS)]
  public function testExternalProvider(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }
}
