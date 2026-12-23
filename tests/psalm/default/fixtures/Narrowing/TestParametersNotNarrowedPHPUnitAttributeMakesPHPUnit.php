<?php

// Test parameters are not narrowed when a PHPUnit attribute makes PHPUnit ignore the @test docblock

namespace Narrowing\TestParametersNotNarrowedPHPUnitAttributeMakesPHPUnit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1];
  }

  /**
   * @test
   */
  #[Attributes\DataProvider('provide')]
  public function ignoredDocblock(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }

  /**
   * @test
   * @dataProvider provide
   */
  public function docblockOnly(mixed $value): void {
    $this->assertTrue(true);
    assertType('int', $value);
  }
}
