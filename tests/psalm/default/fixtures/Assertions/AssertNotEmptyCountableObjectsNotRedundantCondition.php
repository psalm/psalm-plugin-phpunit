<?php

// assertNotEmpty on Countable objects is not a redundant condition

namespace Assertions\AssertNotEmptyCountableObjectsNotRedundantCondition;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /** @param \ArrayObject<int, string> $items */
  public function testCountable(\Countable $countable, \ArrayObject $items): void {
    $this->assertNotEmpty($countable);
    self::assertNotEmpty($items);
  }
}
