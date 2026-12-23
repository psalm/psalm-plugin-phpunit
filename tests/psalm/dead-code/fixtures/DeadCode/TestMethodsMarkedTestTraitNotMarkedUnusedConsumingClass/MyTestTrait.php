<?php

namespace DeadCode\TestMethodsMarkedTestTraitNotMarkedUnusedConsumingClass;

use PHPUnit\Framework\Attributes\Test;

/** @psalm-immutable */
trait MyTestTrait {
  /** @psalm-capabilities read-props */
  #[Test]
  public function itDoesSomething(): void {}
}
