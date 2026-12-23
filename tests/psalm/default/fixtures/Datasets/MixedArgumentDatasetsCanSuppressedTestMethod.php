<?php

// A mixed argument of the datasets can be suppressed on the test method

namespace Datasets\MixedArgumentDatasetsCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return array<array-key, array<array-key, mixed>>
   * @psalm-pure
   */
  public static function provide(): array {
    return [['a']];
  }

  /** @psalm-suppress MixedArgument */
  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertSame('a', $s);
  }
}
