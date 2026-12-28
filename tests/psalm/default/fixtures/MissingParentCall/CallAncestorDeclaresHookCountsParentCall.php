<?php

// A call to the ancestor that declares the hook counts as the parent call

namespace MissingParentCall\CallAncestorDeclaresHookCountsParentCall;

use PHPUnit\Framework\TestCase;

abstract class GrandparentTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }

  #[\Override]
  protected function tearDown(): void {
    parent::tearDown();
  }
}

abstract class ParentTestCase extends GrandparentTestCase {
}

final class NamedAncestorTestCase extends ParentTestCase {
  #[\Override]
  protected function setUp(): void {
    GrandparentTestCase::setUp();
  }
}

final class InheritedParentTestCase extends ParentTestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }
}

final class MissingTestCase extends ParentTestCase {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function tearDown(): void { // error: MissingParentCall "Missing call to parent::tearDown()"
  }
}
