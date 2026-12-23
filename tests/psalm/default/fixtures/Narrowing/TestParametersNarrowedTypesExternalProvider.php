<?php

// Test parameters are narrowed to the types of an external provider

namespace Narrowing\TestParametersNarrowedTypesExternalProvider;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<string, array{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'dataset' => ['a'];
  }
}

final class MyTestCase extends TestCase {
  /**
   * @dataProvider External::provide
   */
  public function testSomething(mixed $name): void {
    $this->assertTrue(true);
    assertType('string', $name);
  }

  #[Attributes\DataProviderExternal(External::class, 'provide')]
  public function testAttribute(mixed $name): void {
    $this->assertTrue(true);
    assertType('string', $name);
  }
}
