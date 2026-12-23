<?php

// Test methods marked with a fully-qualified #[Test] attribute are not marked as unused

namespace DeadCode\TestMethodsMarkedFullyQualifiedTestAttributeNotMarked;

final class MyTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  #[\PHPUnit\Framework\Attributes\Test]
  public function itDoesSomething(): void {}
}
