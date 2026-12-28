<?php

// Assertions without a literal expectation or a plain count are not reported

namespace Assertions\AssertionsWithoutLiteralExpectationPlainCount;

use PHPUnit\Framework\TestCase;

/** @psalm-immutable */
final class Bag {
  /** @psalm-pure */
  public function count(): int { return 1; }
}

final class MyTestCase extends TestCase {
  private const NOTHING = null;

  private function maybe(): ?int {
    return random_int(0, 1) ? 1 : null;
  }

  public function testOthers(): void {
    $flag = random_int(0, 1) === 1;
    $lines = [['a'], ['b']];
    $this->assertNull($this->maybe());
    $this->assertTrue($flag);
    $this->assertCount(2, $lines);
    $this->assertSame(1, $this->maybe());
    $this->assertSame(self::NOTHING, $this->maybe());
    $this->assertEquals(null, $this->maybe());
    $this->assertSame(2, count($lines, COUNT_RECURSIVE));
    $this->assertSame(2, (new Bag())->count());
    $this->assertSame(2, strlen('ab'));
    $this->assertNotSame('2', count($lines));
    $this->assertSame(message: 'no', actual: $this->maybe(), expected: null);
  }
}
