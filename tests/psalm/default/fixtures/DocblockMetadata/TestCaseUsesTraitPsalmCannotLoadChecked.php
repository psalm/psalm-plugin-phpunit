<?php

// A test case that uses a trait Psalm cannot load is checked

namespace DocblockMetadata\TestCaseUsesTraitPsalmCannotLoadChecked;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  // error: UndefinedTrait "Trait DocblockMetadata\TestCaseUsesTraitPsalmCannotLoadChecked\Missing does not exist"
  use Missing;

  /**
   * @group slow */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @group docblock tag, use #[Group] instead"
  public function testSlow(): void {
    $this->assertTrue(true);
  }
}
