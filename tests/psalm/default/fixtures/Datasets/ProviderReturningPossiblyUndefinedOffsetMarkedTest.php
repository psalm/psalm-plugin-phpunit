<?php

// Provider returning possibly undefined offset is marked when test method has no default for that param

namespace Datasets\ProviderReturningPossiblyUndefinedOffsetMarkedTest;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /** @return iterable<string,array{0?:int}> */
  public static function provide() {
    yield "data set name" => rand(0,1) ? [1] : [];
  }
  /**
   * @return void
   */
  // error: InvalidArgument "Argument 1 of Datasets\ProviderReturningPossiblyUndefinedOffsetMarkedTest\MyTestCase::testSomething is not optional, but possibly undefined int provided by Datasets\ProviderReturningPossiblyUndefinedOffsetMarkedTest\MyTestCase::provide():(iterable<string, array{0?: int}>)"
  #[Attributes\DataProvider('provide')]
 public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
