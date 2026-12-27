<?php

// Unpacked arguments, first class callables and other receivers narrow nothing

namespace AssertionNarrowing\UnpackedArgumentsFirstClassCallablesOtherReceivers;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class Helper {
  /**
   * @param list<int> $haystack
   */
  public function assertCount(int $expected, array $haystack): void {
    if ($expected > \count($haystack)) {
      throw new \RuntimeException('Too few');
    }
  }
}
final class MyTestCase extends TestCase {
  /**
   * @param list<int> $a
   * @param list<int> $b
   * @param list<int> $c
   */
  public function testForms(array $a, array $b, array $c, TestCase|Helper $either): void {
    self::assertCount(...[1, $a]);
    $assert = self::assertCount(...);
    $assert(1, $b);
    $either->assertCount(1, $c);
    assertType('list<int>', $a);
    assertType('list<int>', $b);
    assertType('list<int>', $c);
  }
}
