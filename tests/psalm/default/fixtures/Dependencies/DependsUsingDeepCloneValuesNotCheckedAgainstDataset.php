<?php

// #[DependsUsingDeepClone] values are not checked against dataset values of an array provider

namespace Dependencies\DependsUsingDeepCloneValuesNotCheckedAgainstDataset;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testOne(): int {
    $this->assertTrue(true);
    return 1;
  }

  #[\PHPUnit\Framework\Attributes\DataProvider('provide')]
  #[\PHPUnit\Framework\Attributes\DependsUsingDeepClone('testOne')]
  public function testSecond(string $foo, int $bar): void {
    $this->assertSame($foo, (string) $bar);
  }

  /**
   * @return iterable<int, array<int, string>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo']];
  }
}
