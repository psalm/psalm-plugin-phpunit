<?php

// Named #[TestWith] datasets narrow the parameters of the same names

namespace Narrowing\NamedTestWithDatasetsNarrowParametersSameNames;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\TestWithJson;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  #[TestWith(['name' => 'a', 'cents' => 1], 'first')]
  #[TestWithJson('{"cents": 2, "name": "b"}')]
  public function testPrice(mixed $cents, mixed $name): void {
    $this->assertTrue(true);
    assertType('int', $cents);
    assertType('string', $name);
  }
}
