<?php

// Invalid dataset shape is reported

namespace Datasets\InvalidDatasetShapeReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<string,array{string}>
   * @psalm-pure
   */
  public static function provide() {
    yield "data set name" => ["str"];
  }
  /**
   * @return void
   */
  // error: InvalidArgument "Argument 1 of Datasets\InvalidDatasetShapeReported\MyTestCase::testSomething expects int, string provided by Datasets\InvalidDatasetShapeReported\MyTestCase::provide():(iterable[pure]<string, list{string}>)"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
