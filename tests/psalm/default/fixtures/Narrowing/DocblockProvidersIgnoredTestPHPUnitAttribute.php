<?php

// Docblock providers are ignored when the test has a PHPUnit attribute

namespace Narrowing\DocblockProvidersIgnoredTestPHPUnitAttribute;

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
   * @dataProvider provide
   */
  #[Attributes\Test]
  public function something(mixed $number): void {
    $this->assertTrue(true);
    assertType('mixed', $number);
  }
}
