<?php

// The keys of a #[TestWith] dataset are checked as argument names

namespace NamedDatasets\KeysTestWithDatasetCheckedArgumentNames;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\TestWithJson;

trait TestsSomething {
  // error: InvalidNamedArgument "Cannot use positional argument after named argument in the dataset of #[TestWith]"
  #[TestWith(['second' => 1, 2])]
  public function testInTrait(int $first, int $second = 0): void {
    $this->assertSame($first, $second);
  }
}

final class MyTestCase extends TestCase {
  use TestsSomething;

  private const ROW = ['second' => 1, 2];

  // error: InvalidNamedArgument "Cannot use positional argument after named argument in the dataset of #[TestWith]"
  #[TestWith(self::ROW)]
  public function testConstant(int $first, int $second = 0): void {
    $this->assertSame($first, $second);
  }

  // error: InvalidNamedArgument "Cannot use positional argument after named argument in the dataset of #[TestWithJson]"
  #[TestWithJson('{"second": 1, "0": 2}')]
  public function testJson(int $first, int $second = 0): void {
    $this->assertSame($first, $second);
  }

  // error: InvalidNamedArgument "Parameter $typo does not exist on NamedDatasets\KeysTestWithDatasetCheckedArgumentNames\MyTestCase::testUnknown, provided by #[TestWith]:(list{array{typo: 2, value: 1}})"
  #[TestWith(['value' => 1, 'typo' => 2])]
  public function testUnknown(int $value): void {
    $this->assertSame(1, $value);
  }

  // error: InvalidNamedArgument "Cannot use positional argument after named argument in the dataset of #[TestWith]"
  #[TestWith(['second' => 1, 2])]
  public function testPositionalAfterNamed(int $first, int $second = 0): void {
    $this->assertSame($first, $second);
  }
}
