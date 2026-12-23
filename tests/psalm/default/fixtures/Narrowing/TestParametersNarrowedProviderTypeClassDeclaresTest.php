<?php

// Test parameters are narrowed to the provider type of the class that declares the test

namespace Narrowing\TestParametersNarrowedProviderTypeClassDeclaresTest;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int, array{int|string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1];
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(mixed $value): void {
    /** @psalm-trace $value */
    $this->assertTrue(true); // error: Trace "$value: int|string"
  }
}

final class ChildTestCase extends BaseTestCase {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  #[\Override]
  public static function provide(): iterable {
    yield [1];
  }
}
