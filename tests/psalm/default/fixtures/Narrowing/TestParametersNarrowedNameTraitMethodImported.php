<?php

// Test parameters are narrowed by the name a trait method is imported with

namespace Narrowing\TestParametersNarrowedNameTraitMethodImported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

trait MyTestTrait {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1];
  }

  #[Attributes\DataProvider('provide')]
  public function something(mixed $value): void {
    /** @psalm-trace $value */
    $this->assertTrue(true); // error: Trace "$value: int", Trace "$value: mixed"
  }
}

final class AliasedTestCase extends TestCase {
  use MyTestTrait { something as testSomething; }
}

final class PlainTestCase extends TestCase {
  use MyTestTrait;
}

trait AliasingTrait {
  use MyTestTrait { something as testSomething; }
}

final class NestedAliasTestCase extends TestCase {
  use AliasingTrait;
}
