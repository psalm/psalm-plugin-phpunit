<?php

// #[TestWith] narrows the parameters of trait and inherited tests

namespace Narrowing\TestWithNarrowsParametersTraitInheritedTests;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

use function Psalm\Testing\assertType;

trait Prices {
  #[TestWith([100])]
  public function testTrait(mixed $cents): void {
    $this->assertTrue(true);
    assertType('int', $cents);
  }
}

abstract class BaseTestCase extends TestCase {
  #[TestWith(['a'])]
  public function testInherited(mixed $name): void {
    $this->assertTrue(true);
    assertType('string', $name);
  }
}

final class FirstTest extends BaseTestCase {
  use Prices;
}

final class SecondTest extends BaseTestCase {
  use Prices;
}
