<?php

// The values of a #[TestWith] dataset are counted without those of #[Depends]

namespace Dependencies\ValuesTestWithDatasetCountedWithoutThoseDepends;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\TestWith;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  #[TestWith([1])]
  #[Depends('testOne')]
  public function testExact(int $value, string $one): void {
    $this->assertSame((string) $value, $one);
  }

  // error: TooManyArguments "Too many arguments for Dependencies\ValuesTestWithDatasetCountedWithoutThoseDepends\MyTestCase::testTooMany - expecting 2 but saw 3 provided by #[TestWith]:(list{list{1, 'a', 'b'}})"
  #[TestWith([1, 'a', 'b'])]
  #[Depends('testOne')]
  public function testTooMany(int $value, string $one): void {
    $this->assertSame((string) $value, $one);
  }
}
