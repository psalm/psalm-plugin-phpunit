<?php

// Calling a test method directly is not checked against the provider types

namespace Narrowing\CallingTestMethodDirectlyNotCheckedAgainstProviderTypes;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{data: array<string, string>}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'dataset' => ['data' => ['a' => 'b']];
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(array $data): void {
    $this->assertTrue(true);
    assertType('array<string, string>', $data);
  }

  public function testCaller(): void {
    $this->testSomething(['a' => 1]);
  }
}
