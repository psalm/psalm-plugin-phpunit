<?php

// Psalter keeps count comparisons other than the usual ones, and suppressed ones

namespace Assertions\PsalterKeepsCountComparisonsOtherThanUsualOnes;

use PHPUnit\Framework\TestCase;

trait ComparesCounts {
  public function check(): void {
    TestCase::assertSame(3, count([1, 2]));
  }
}

final class MyTestCase extends TestCase {
  use ComparesCounts;

  /**
   * @param list<int>|null $nullable
   * @param array<int>|\Iterator<int, int> $iterable
   * @param list<int> $items
   */
  public function check(mixed $mixed, ?array $nullable, array|\Iterator $iterable, array $items): void {
    $this->assertSame(3, count($mixed));
    $this->assertSame(3, count($nullable));
    $this->assertSame(3, count($iterable));
    $this->assertSame(count($items), 3);
    $this->assertSame(3, /* items */ count($items));
    $this->assertSame(3, count($items /* items */));
  }

  /**
   * @param list<int> $items
   * @psalm-suppress UnspecificCountAssertion
   */
  public function suppressed(array $items): void {
    $this->assertSame(3, count($items));
  }

  /**
   * @param list<int> $items
   */
  public function control(array $items): void {
    $this->assertSame(3, count($items));
  }
}
