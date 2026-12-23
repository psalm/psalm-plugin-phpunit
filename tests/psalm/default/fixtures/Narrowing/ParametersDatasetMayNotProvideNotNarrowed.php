<?php

// Parameters that a dataset may not provide are not narrowed

namespace Narrowing\ParametersDatasetMayNotProvideNotNarrowed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{label: string, cents?: int}>
   * @psalm-pure
   */
  public static function optionalKey(): iterable {
    yield ['label' => 'a'];
  }

  /**
   * @return iterable<int, array{int, string}>
   * @psalm-pure
   */
  public static function full(): iterable {
    yield [1, 'a'];
  }

  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function short(): iterable {
    yield [1];
  }

  #[Attributes\DataProvider('optionalKey')]
  public function testOptionalKey(mixed $label, mixed $cents = null): void {
    $this->assertTrue(true);
    assertType('string', $label);
    assertType('mixed', $cents);
  }

  #[Attributes\DataProvider('full')]
  #[Attributes\DataProvider('short')]
  public function testOmittedByOneProvider(mixed $number, mixed $name = null): void {
    $this->assertTrue(true);
    assertType('int', $number);
    assertType('mixed', $name);
  }
}
