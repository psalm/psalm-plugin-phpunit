<?php

// A dataset that is certainly empty lacks the required arguments

namespace Datasets\DatasetCertainlyEmptyLacksRequiredArguments;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[]];
  }

  // error: TooFewArguments "Too few arguments for Datasets\DatasetCertainlyEmptyLacksRequiredArguments\MyTestCase::testInline - expecting at least 1, but saw 0 provided by #[TestWith]:(list{array<never, never>})"
  #[TestWith([])]
  public function testInline(int $value): void {
    $this->assertSame(1, $value);
  }

  // error: TooFewArguments "Too few arguments for Datasets\DatasetCertainlyEmptyLacksRequiredArguments\MyTestCase::testProvided - expecting at least 1, but saw 0 provided by Datasets\DatasetCertainlyEmptyLacksRequiredArguments\MyTestCase::provide():(iterable<int, array<never, never>>)"
  #[DataProvider('provide')]
  public function testProvided(int $value): void {
    $this->assertSame(1, $value);
  }

  #[TestWith([])]
  public function testDefault(int $value = 1): void {
    $this->assertSame(1, $value);
  }
}
