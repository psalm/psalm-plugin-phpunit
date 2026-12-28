<?php

// Test parameters are narrowed to the union of several #[TestWith] and #[TestWithJson] datasets

namespace Narrowing\TestParametersNarrowedUnionSeveralTestWithTestWithJson;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\TestWithJson;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  #[TestWith([1])]
  #[TestWith(['a'])]
  #[TestWithJson('[true]')]
  public function testValue(mixed $value): void {
    $this->assertTrue(true);
    assertType('bool|int|string', $value);
  }
}
