<?php

// Parameters that receive the return value of a depended-upon test are not narrowed

namespace Narrowing\ParametersReceiveReturnValueDependedUponTestNotNarrowed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  /**
   * @return iterable<int, array<int, int>>
   * @psalm-pure
   */
  public static function array(): iterable {
    yield [1];
  }

  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function shape(): iterable {
    yield [1];
  }

  #[Attributes\DataProvider('array')]
  #[Attributes\Depends('testOne')]
  public function testFromArray(mixed $value, mixed $dependency): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
    assertType('mixed', $dependency);
  }

  #[Attributes\DataProvider('shape')]
  #[Attributes\Depends('testOne')]
  public function testFromShape(mixed $value, mixed $dependency): void {
    $this->assertTrue(true);
    assertType('int', $value);
    assertType('mixed', $dependency);
  }
}
