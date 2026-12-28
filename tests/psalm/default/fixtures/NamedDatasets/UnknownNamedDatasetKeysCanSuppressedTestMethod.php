<?php

// Unknown named dataset keys can be suppressed on the test method

namespace NamedDatasets\UnknownNamedDatasetKeysCanSuppressedTestMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{cents: int, currency: string}>
   * @psalm-pure
   */
  public static function provideMoney(): iterable {
    yield 'one euro' => ['cents' => 100, 'currency' => 'EUR'];
  }

  /**
   * @psalm-suppress InvalidNamedArgument
   */
  #[DataProvider('provideMoney')]
  public function testCents(int $cents): void {
    $this->assertSame(100, $cents);
  }
}
