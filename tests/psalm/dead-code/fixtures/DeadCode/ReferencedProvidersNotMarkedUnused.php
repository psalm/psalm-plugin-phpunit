<?php

// Referenced providers are not marked as unused

namespace DeadCode\ReferencedProvidersNotMarkedUnused;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<string,array{int}>
   * @psalm-pure
   */
  public static function provide() {
    yield "data set name" => [1];
  }
  /**
   * @return void
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
