<?php

// A parent whose setUp comes from a trait is checked

namespace MissingParentCall\ParentWhoseSetUpComesTraitChecked;

use PHPUnit\Framework\TestCase;

trait SharedSetUp {
  protected function setUp(): void {
  }
}

abstract class BaseTestCase extends TestCase {
  use SharedSetUp;
}

final class MyTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function setUp(): void { // error: MissingParentCall "Missing call to parent::setUp()"
  }
}
