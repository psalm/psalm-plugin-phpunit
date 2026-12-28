<?php

// #[TestWith] does not narrow what the datasets do not prove

namespace Narrowing\TestWithDoesNotNarrowWhatDatasetsDoNotProve;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\TestWithJson;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  public function testOne(): int {
    return 1;
  }

  #[TestWith([1])]
  #[TestWithJson('{')]
  public function testUnreadable(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }

  #[TestWith([1, 2])]
  // error: TooFewArguments "Too few arguments for Narrowing\TestWithDoesNotNarrowWhatDatasetsDoNotProve\MyTestCase::testMissing - expecting at least 2, but saw 1 provided by #[TestWith]:(list{list{1}})"
  #[TestWith([1])]
  public function testMissing(mixed $first, mixed $second): void {
    $this->assertTrue(true);
    assertType('mixed', $second);
  }

  #[Depends('testOne')]
  #[TestWith(['a'])]
  public function testDependency(mixed $value, mixed $dependency): void {
    $this->assertTrue(true);
    assertType('mixed', $dependency);
  }

  #[TestWith([1, 2, 3])]
  public function testSignature(float $float, mixed $optional = null, mixed ...$rest): void {
    $this->assertTrue(true);
    assertType('float', $float);
    assertType('mixed', $optional);
    assertType('array<array-key, mixed>', $rest);
  }
}
