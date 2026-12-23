<?php

// Test parameters are narrowed per class that uses a test trait

namespace Narrowing\TestParametersNarrowedPerClassUsesTestTrait;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

trait MyTestTrait {
  /**
   * @return iterable<int, array{int|string}>
   * @psalm-pure
   */
  abstract public static function provide(): iterable;

  #[Attributes\DataProvider('provide')]
  public function testSomething(mixed $value): void {
    /** @psalm-trace $value */
    $this->assertTrue(true); // error: Trace "$value: int", Trace "$value: string"
  }
}

final class IntTestCase extends TestCase {
  use MyTestTrait;

  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  #[\Override]
  public static function provide(): iterable {
    yield [1];
  }
}

final class StringTestCase extends TestCase {
  use MyTestTrait;

  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  #[\Override]
  public static function provide(): iterable {
    yield ['a'];
  }
}
