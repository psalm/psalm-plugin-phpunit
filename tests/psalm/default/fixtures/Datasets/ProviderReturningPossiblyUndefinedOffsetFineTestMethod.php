<?php

// Provider returning possibly undefined offset is fine when test method has default for that param

namespace Datasets\ProviderReturningPossiblyUndefinedOffsetFineTestMethod;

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
  #[Attributes\DataProvider('provide')]
 public function testSomething(int $int = 2) {
    $this->assertSame(1, $int);
  }
}
