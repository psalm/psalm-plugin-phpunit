<?php

namespace DeadCode\TestMethodsMarkedPartiallyImportedAttributesTestTrait;

use PHPUnit\Framework\Attributes;

/** @psalm-immutable */
trait MyTestTrait {
  /** @psalm-capabilities read-props */
  #[Attributes\Test]
  public function itDoesSomething(): void {}
}
