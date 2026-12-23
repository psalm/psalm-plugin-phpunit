<?php

// A call on an unknown class is left to UndefinedClass

namespace MissingParentCall\CallUnknownClassLeftUndefinedClass;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

final class MyTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function setUp(): void {
    // error: UndefinedClass "Class, interface or enum named MissingParentCall\CallUnknownClassLeftUndefinedClass\UnknownTestCase does not exist"
    UnknownTestCase::setUp();
  }
}
