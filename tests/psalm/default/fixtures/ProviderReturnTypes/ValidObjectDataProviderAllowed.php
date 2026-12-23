<?php

// Valid object data provider is allowed

namespace ProviderReturnTypes\ValidObjectDataProviderAllowed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return \ArrayObject<string,array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    /** @var \ArrayObject<string,array<int,int>> */
    return new \ArrayObject([
      "data set name" => [1],
    ]);
  }
  /**
   * @return void
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
