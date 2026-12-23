<?php

// A parent call inside a closure or a first class callable does not count

namespace MissingParentCall\ParentCallInsideClosureFirstClassCallableDoesNotCount;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }

  #[\Override]
  public static function setUpBeforeClass(): void {
    parent::setUpBeforeClass();
  }

  #[\Override]
  public static function tearDownAfterClass(): void {
    parent::tearDownAfterClass();
  }
}

final class MyTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function setUp(): void { // error: MissingParentCall "Missing call to parent::setUp()"
    $later = function (): void {
      parent::setUp();
    };
  }

  /** @psalm-capabilities read-props */
  #[\Override]
  // error: MissingParentCall "Missing call to parent::setUpBeforeClass()"
  public static function setUpBeforeClass(): void {
    $callable = parent::setUpBeforeClass(...);
  }

  /** @psalm-capabilities read-props */
  #[\Override]
  // error: MissingParentCall "Missing call to parent::tearDownAfterClass()"
  public static function tearDownAfterClass(): void {
    $later = static fn(): mixed => parent::tearDownAfterClass();
  }
}
