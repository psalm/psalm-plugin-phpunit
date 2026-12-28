<?php

// A call to self or static instead of the parent does not count

namespace MissingParentCall\CallSelfStaticInsteadParentDoesNotCount;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }

  #[\Override]
  protected function tearDown(): void {
    parent::tearDown();
  }
}

final class SelfTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function setUp(): void { // error: MissingParentCall "Missing call to parent::setUp()"
    self::setUp();
  }
}

final class StaticTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function tearDown(): void { // error: MissingParentCall "Missing call to parent::tearDown()"
    static::tearDown();
  }
}
