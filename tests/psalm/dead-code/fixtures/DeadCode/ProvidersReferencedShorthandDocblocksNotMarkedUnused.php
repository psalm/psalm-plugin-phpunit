<?php

// Providers referenced in shorthand docblocks are not marked as unused

namespace DeadCode\ProvidersReferencedShorthandDocblocksNotMarkedUnused;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array<int,int>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield "dataset name" => [1];
  }
  /**
   * @dataProvider provide
   * @psalm-capabilities read-props
   */
  public function testSomething(int $_p): void {}
}
