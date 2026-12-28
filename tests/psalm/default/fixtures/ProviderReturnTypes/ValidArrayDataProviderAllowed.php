<?php

// Valid array data provider is allowed

namespace ProviderReturnTypes\ValidArrayDataProviderAllowed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return array<string, array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    return [
      "data set name" => [1],
    ];
  }
  /**
   * @return void
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
