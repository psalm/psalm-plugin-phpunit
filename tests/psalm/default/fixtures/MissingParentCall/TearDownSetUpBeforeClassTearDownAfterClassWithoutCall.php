<?php

// tearDown, setUpBeforeClass and tearDownAfterClass without a call to the parent are reported

namespace MissingParentCall\TearDownSetUpBeforeClassTearDownAfterClassWithoutCall;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function tearDown(): void {
    parent::tearDown();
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
  protected function tearDown(): void { // error: MissingParentCall "Missing call to parent::tearDown()"
  }

  /** @psalm-capabilities read-props */
  #[\Override]
  // error: MissingParentCall "Missing call to parent::setUpBeforeClass()"
  public static function setUpBeforeClass(): void {
  }

  /** @psalm-capabilities read-props */
  #[\Override]
  // error: MissingParentCall "Missing call to parent::tearDownAfterClass()"
  public static function tearDownAfterClass(): void {
  }
}
