<?php

// The #[TestWith] datasets of a test of a trait are checked

namespace Datasets\TestWithDatasetsTestTraitChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

trait TestsSomething {
  // error: InvalidArgument "Argument 1 of Datasets\TestWithDatasetsTestTraitChecked\MyTestCase::testSomething expects int, 'not an int' provided by #[TestWith]:(list{list{'not an int'}})"
  #[TestWith(['not an int'])]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}

final class MyTestCase extends TestCase {
  use TestsSomething;
}
