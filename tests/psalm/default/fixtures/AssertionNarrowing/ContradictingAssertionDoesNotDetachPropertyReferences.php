<?php

// A contradicting assertion does not detach a property from its references

namespace AssertionNarrowing\ContradictingAssertionDoesNotDetachPropertyReferences;

use PHPUnit\Framework\TestCase;

final class State {
  /** @var list<string> */
  public array $names = [];
}

final class App {
  public function __construct(private readonly State $state) {}

  public function run(): void {
    $this->state->names = ['a'];
  }
}

final class MyTestCase extends TestCase {
  public function testReferenceToProperty(): void {
    $state = new State();
    $app = new App($state);
    $state->names = [];
    $names = &$state->names;
    $app->run();
    self::assertCount(1, $state->names);
    $names = [];
    self::assertSame([], $state->names);
  }

  public function testPropertyIsReference(): void {
    $state = new State();
    $app = new App($state);
    $names = [];
    $state->names = &$names;
    $app->run();
    self::assertCount(1, $state->names);
    $names = [];
    self::assertSame([], $state->names);
  }
}
