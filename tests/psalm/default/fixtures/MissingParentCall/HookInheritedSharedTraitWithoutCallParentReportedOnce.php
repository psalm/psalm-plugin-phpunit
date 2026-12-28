<?php

// A hook inherited from a shared trait without a call to the parent is reported once, at the trait

namespace MissingParentCall\HookInheritedSharedTraitWithoutCallParentReportedOnce;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

/** @psalm-immutable */
trait NoParentSetUp {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function setUp(): void { // error: MissingParentCall "Missing call to parent::setUp()"
  }
}

final class FirstTestCase extends BaseTestCase {
  use NoParentSetUp;
}

final class SecondTestCase extends BaseTestCase {
  use NoParentSetUp;
}
