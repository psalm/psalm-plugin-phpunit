<?php

// Provider returning optional offsets is fine when test method has defaults for those params (specified as constants)

namespace Datasets\ProviderReturningOptionalOffsetsFineTestMethodDefaults;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /** @var string */
  const S = "s";
  /** @return iterable<string,array{0:int,1?:string}> */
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
