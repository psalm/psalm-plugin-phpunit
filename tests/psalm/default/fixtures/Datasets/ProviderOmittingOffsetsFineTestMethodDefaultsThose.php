<?php

// Provider omitting offsets is fine when test method has defaults for those params (specified as constants)

namespace Datasets\ProviderOmittingOffsetsFineTestMethodDefaultsThose;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /** @var string */
  const S = "s";
  /** @return iterable<string,list{int,...}> */
  public static function provide() {
    yield "data set name" => rand(0,1) ? [1] : [1, "ss"];
  }
  /**
   * @return void
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int, string $_str = self::S) {
    $this->assertSame(1, $int);
  }
}
