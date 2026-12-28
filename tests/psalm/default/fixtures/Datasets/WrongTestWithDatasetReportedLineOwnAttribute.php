<?php

// A wrong #[TestWith] dataset is reported on the line of its own attribute

namespace Datasets\WrongTestWithDatasetReportedLineOwnAttribute;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class MyTestCase extends TestCase {
  #[TestWith([1])]
  // error: InvalidArgument "Argument 1 of Datasets\WrongTestWithDatasetReportedLineOwnAttribute\MyTestCase::testSomething expects int, 'not an int' provided by #[TestWith]:(list{list{'not an int'}})"
  #[TestWith(['not an int'])]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
