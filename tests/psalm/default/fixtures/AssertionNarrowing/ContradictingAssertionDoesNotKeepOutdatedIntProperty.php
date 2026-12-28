<?php

// A contradicting assertion does not keep the outdated int of a property without a declared type

namespace AssertionNarrowing\ContradictingAssertionDoesNotKeepOutdatedIntProperty;

use PHPUnit\Framework\TestCase;

final class App {
  public function __construct(private readonly \stdClass $state) {}

  public function run(): void {
    $this->state->count = 7;
  }
}

final class MyTestCase extends TestCase {
  public function testRun(): void {
    $state = new \stdClass();
    $app = new App($state);
    $state->count = 0;
    $app->run();
    self::assertGreaterThan(5, $state->count);
    self::assertSame(7, $state->count);
  }
}
