<?php

// Data providers in traits are not marked as unused

namespace DeadCode\DataProvidersTraitsNotMarkedUnused;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
trait MyTestTrait {
  /**
   * @return iterable<int,array{int}>
   * @psalm-pure
   */
  public static function provide() { return [[1]]; }
}
final class MyTestCase extends TestCase {
  use MyTestTrait;
  /**
   * @return void
   * @psalm-capabilities read-props
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $_i) {}
}
