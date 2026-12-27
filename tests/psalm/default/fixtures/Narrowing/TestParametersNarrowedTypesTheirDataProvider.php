<?php

// Test parameters are narrowed to the types of their data provider

namespace Narrowing\TestParametersNarrowedTypesTheirDataProvider;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class SomeTest extends TestCase {
  /**
   * @return array<string, array{data: array<string, string>}>
   * @psalm-pure
   */
  public static function getData(): array {
    return ['some data' => ['data' => ['foo' => 'bar', 'bar' => 'foo']]];
  }

  #[\PHPUnit\Framework\Attributes\DataProvider('getData')]
  public function testSomething(array $data): void {
    foreach ($data as $key => $value) {
      $this->assertNotEmpty($key . $value);
    }
    assertType('array<string, string>', $data);
  }
}
