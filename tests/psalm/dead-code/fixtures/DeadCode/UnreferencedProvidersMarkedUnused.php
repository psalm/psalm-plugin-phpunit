<?php

// Unreferenced providers are marked as unused

namespace DeadCode\UnreferencedProvidersMarkedUnused;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<string,array{int}>
   * @psalm-pure
   */
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\UnreferencedProvidersMarkedUnused\MyTestCase::provide"
  public static function provide() {
    yield "data set name" => [1];
  }
  /**
   * @return void
   */
  public function testSomething(int $int) {
    $this->assertSame(1, $int);
  }
}
