<?php

// The comparison method of assertObjectEquals is used by PHPUnit

namespace DeadCode\ComparisonMethodAssertObjectEqualsUsedPHPUnit;

use PHPUnit\Framework\TestCase;

/** @psalm-immutable */
final class Money {
  public function __construct(private int $cents) {}

  public function equals(self $other): bool {
    return $this->cents === $other->cents;
  }

  public function sameAs(self $other): bool {
    return $this->cents === $other->cents;
  }

  public function differs(self $other): bool {
    return $this->cents !== $other->cents;
  }

  public function matches(self $other): bool {
    return $this->cents === $other->cents;
  }

  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\ComparisonMethodAssertObjectEqualsUsedPHPUnit\Money::unused"
  public function unused(self $other): bool {
    return $this->cents === $other->cents;
  }
}

final class MyTestCase extends TestCase {
  public function testMoney(): void {
    self::assertObjectEquals(new Money(1), new Money(1));
    $this->assertObjectEquals(new Money(1), new Money(1), 'sameAs');
    self::assertObjectNotEquals(new Money(1), new Money(1), 'differs');
    self::assertThat(new Money(1), self::objectEquals(new Money(1), 'matches'));
  }
}
