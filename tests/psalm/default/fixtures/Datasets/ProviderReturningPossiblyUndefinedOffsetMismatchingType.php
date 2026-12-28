<?php

// Provider returning possibly undefined offset with mismatching type is reported even when test method has default for that param

namespace Datasets\ProviderReturningPossiblyUndefinedOffsetMismatchingType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /** @return iterable<string,array{0?:string}> */
  public static function provide() {
    yield "data set name" => rand(0,1) ? ["1"] : [];
  }
  /**
   * @return void
   */
  // error: InvalidArgument "Argument 1 of Datasets\ProviderReturningPossiblyUndefinedOffsetMismatchingType\MyTestCase::testSomething expects int, string provided by Datasets\ProviderReturningPossiblyUndefinedOffsetMismatchingType\MyTestCase::provide():(iterable<string, array{0?: string}>)"
  #[Attributes\DataProvider('provide')]
 public function testSomething(int $int = 2) {
    $this->assertSame(1, $int);
  }
}
