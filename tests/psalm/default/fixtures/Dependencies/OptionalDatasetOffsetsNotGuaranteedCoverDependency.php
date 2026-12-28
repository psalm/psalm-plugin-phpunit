<?php

// Optional dataset offsets are not guaranteed to cover dependency params

namespace Dependencies\OptionalDatasetOffsetsNotGuaranteedCoverDependency;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  // error: InvalidArgument "Argument 1 of Dependencies\OptionalDatasetOffsetsNotGuaranteedCoverDependency\MyTestCase::testSecond is not optional, but possibly undefined string provided by Dependencies\OptionalDatasetOffsetsNotGuaranteedCoverDependency\MyTestCase::provide():(iterable<int, array{0?: string}>)"
  // error: TooFewArguments "Too few arguments for Dependencies\OptionalDatasetOffsetsNotGuaranteedCoverDependency\MyTestCase::testSecond - expecting at least 1, but saw 0 provided by Dependencies\OptionalDatasetOffsetsNotGuaranteedCoverDependency\MyTestCase::provide():(iterable<int, array{0?: string}>)"
  #[Attributes\DataProvider('provide')]
  #[Attributes\Depends('testOne')]
  public function testSecond(string $foo, string $baz, string $bar): void {
    $this->assertSame($foo, $bar . $baz);
  }

  /**
   * @return iterable<int, array{0?: string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[]];
  }
}
