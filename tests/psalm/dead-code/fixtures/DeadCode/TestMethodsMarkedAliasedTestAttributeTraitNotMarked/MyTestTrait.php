<?php

namespace DeadCode\TestMethodsMarkedAliasedTestAttributeTraitNotMarked;

use PHPUnit\Framework\Attributes\Test as PHPUnitTest;

/** @psalm-immutable */
trait MyTestTrait {
  /** @psalm-capabilities read-props */
  #[PHPUnitTest]
  public function itDoesSomething(): void {}
}
