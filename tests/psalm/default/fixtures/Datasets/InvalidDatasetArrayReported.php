<?php

// Invalid dataset array is reported

namespace Datasets\InvalidDatasetArrayReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<string,array<int, string|int>>
   * @psalm-pure
   */
  public static function provide() {
    yield "data set name" => ["str"];
  }
  /**
   * @return void
   */
  // error: PossiblyInvalidArgument "Argument 1 of Datasets\InvalidDatasetArrayReported\MyTestCase::testSomething expects int, int|string provided by Datasets\InvalidDatasetArrayReported\MyTestCase::provide():(iterable[pure]<string, array<int, int|string>>)"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
