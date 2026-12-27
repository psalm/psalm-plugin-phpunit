<?php

// The implementation of a comparison method declared by an interface is used by PHPUnit

namespace DeadCode\ImplementationComparisonMethodDeclaredInterfaceUsed;

use PHPUnit\Framework\TestCase;

/** @psalm-immutable */
interface Comparable {
  public function equals(self $other): bool;
}

/** @psalm-immutable */
final class Money implements Comparable {
  #[\Override]
  public function equals(Comparable $other): bool {
    return $other === $this;
  }
}

final class MyTestCase extends TestCase {
  public function testMoney(): void {
    $this->compare(new Money());
  }

  private function compare(Comparable $money): void {
    self::assertObjectEquals($money, $money);
  }
}
