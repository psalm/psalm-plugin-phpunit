<?php

// Valid generator data provider is allowed

namespace ProviderReturnTypes\ValidGeneratorDataProviderAllowed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return \Generator<int,array<int,int>,mixed,void>
   * @psalm-pure
   */
  public static function provide() {
    yield [1];
  }
  /**
   * @return void
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
