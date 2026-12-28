<?php

// A contradicting assertion keeps a property without a declared type an array

namespace AssertionNarrowing\ContradictingAssertionKeepsPropertyWithoutDeclaredType;

use PHPUnit\Framework\TestCase;

final class App {
  public function __construct(private readonly \stdClass $state) {}

  public function run(): void {
    $this->state->keys = ['a', 'b'];
    $this->state->errors = [];
  }
}

final class MyTestCase extends TestCase {
  public function testRun(): void {
    $state = new \stdClass();
    $app = new App($state);
    $state->keys = [];
    $state->errors = ['a'];
    $app->run();
    self::assertContains('a', $state->keys);
    self::assertContains('b', $state->keys);
    self::assertSame('b', $state->keys[1]);
    self::assertEmpty($state->errors);
    self::assertCount(0, $state->errors);
  }
}
