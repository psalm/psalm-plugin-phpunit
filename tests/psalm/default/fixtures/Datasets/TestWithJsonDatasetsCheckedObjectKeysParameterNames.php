<?php

// #[TestWithJson] datasets are checked, object keys as parameter names

namespace Datasets\TestWithJsonDatasetsCheckedObjectKeysParameterNames;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWithJson;

final class MyTestCase extends TestCase {
  // error: InvalidArgument "Argument 2 of Datasets\TestWithJsonDatasetsCheckedObjectKeysParameterNames\MyTestCase::testList expects string, 2 provided by #[TestWithJson]:(list{list{1, 2}})"
  #[TestWithJson('[1, 2]')]
  public function testList(int $first, string $second): void {
    $this->assertSame((string) $first, $second);
  }

  // error: InvalidArgument "Argument 1 ($value) of Datasets\TestWithJsonDatasetsCheckedObjectKeysParameterNames\MyTestCase::testObject expects int, 'not an int' provided by #[TestWithJson]:(list{array{value: 'not an int'}})"
  #[TestWithJson('{"value": "not an int"}')]
  public function testObject(int $value): void {
    $this->assertSame(1, $value);
  }

  private const ROW = '["not an int"]';

  // error: InvalidArgument "Argument 1 of Datasets\TestWithJsonDatasetsCheckedObjectKeysParameterNames\MyTestCase::testConstant expects int, 'not an int' provided by #[TestWithJson]:(list{list{'not an int'}})"
  #[TestWithJson(self::ROW)]
  public function testConstant(int $value): void {
    $this->assertSame(1, $value);
  }
}
