<?php

// An assertion that contradicts the declared type keeps the known type

namespace AssertionNarrowing\AssertionContradictsDeclaredTypeKeepsKnownType;

use PHPUnit\Framework\TestCase;

final class Wrong {
  /** @var array{int} */
  public array $one = [1];
  /** @var array{int}|null */
  public ?array $nullable = null;
}

final class MyTestCase extends TestCase {
  public function testDocblock(Wrong $wrong): void {
    self::assertNotNull($wrong->nullable);
    self::assertCount(2, $wrong->one);
    self::assertCount(2, $wrong->nullable);
    echo $wrong->one[0], $wrong->nullable[0];
  }
}
