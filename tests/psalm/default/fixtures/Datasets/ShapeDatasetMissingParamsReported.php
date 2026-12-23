<?php

// Shape dataset with missing params is reported

namespace Datasets\ShapeDatasetMissingParamsReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<string,array{int}>
   * @psalm-pure
   */
  public static function provide() {
    yield "data set name" => [1];
  }
  /**
   * @return void
   */
  // error: TooFewArguments "Too few arguments for Datasets\ShapeDatasetMissingParamsReported\MyTestCase::testSomething - expecting at least 2, but saw 1 provided by Datasets\ShapeDatasetMissingParamsReported\MyTestCase::provide():(iterable[pure]<string, list{int}>)"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int, int $i) {
    $this->assertSame(1, $int);
  }
}
