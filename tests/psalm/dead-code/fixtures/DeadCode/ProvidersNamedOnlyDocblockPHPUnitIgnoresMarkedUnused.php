<?php

// Providers named only by a docblock that PHPUnit ignores are marked as unused

namespace DeadCode\ProvidersNamedOnlyDocblockPHPUnitIgnoresMarkedUnused;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Group;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<string, array{int}>
   * @psalm-pure
   */
  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\ProvidersNamedOnlyDocblockPHPUnitIgnoresMarkedUnused\MyTestCase::provideCents"
  public static function provideCents(): iterable {
    yield 'one euro' => [100];
  }

  /**
   * @dataProvider provideCents
   */
  #[Group('money')]
  public function testCents(int $cents = 100): void {
    $this->assertSame(100, $cents);
  }
}
